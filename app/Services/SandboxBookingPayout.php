<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use DomainException;
use Illuminate\Support\Facades\DB;
use Stripe\StripeClient;

class SandboxBookingPayout
{
    public function isConfigured(): bool
    {
        return app()->environment('local')
            && str_starts_with((string) config('services.stripe.secret'), 'sk_test_')
            && filled(config('services.stripe.sandbox_owner_email'))
            && str_starts_with((string) config('services.stripe.sandbox_owner_account'), 'acct_');
    }

    public function process(int $bookingId, bool $release): array
    {
        if (! $this->isConfigured()) {
            throw new DomainException('A local Stripe Sandbox and a configured owner account are required.');
        }

        return DB::transaction(function () use ($bookingId, $release): array {
            $booking = Booking::query()->lockForUpdate()->findOrFail($bookingId);
            $payments = $booking->payments()->where('status', 'paid')->whereNotNull('stripe_usd_cents')->lockForUpdate()->get();

            if (! in_array($booking->status, ['confirmed', 'completed'], true) || $payments->count() !== 1) {
                throw new DomainException('The booking must be confirmed or completed and have one paid Stripe payment.');
            }

            $payment = $payments->first();
            $details = $booking->details()->get(['end_at']);
            $ends = $details->max('end_at');
            $owner = $booking->venue?->owner;
            if (! $ends || $details->contains(fn ($detail) => $detail->end_at === null)
                || ! $owner || $owner->email !== config('services.stripe.sandbox_owner_email')) {
                throw new DomainException('The booking needs an end time and a matching Sandbox owner account.');
            }

            $total = (int) $payment->stripe_usd_cents;
            $commission = intdiv($total + 5, 10);
            $share = $total - $commission;
            $result = ['share' => $share, 'commission' => $commission, 'ends' => $ends, 'transfer' => $payment->stripe_transfer_id];

            if (! $release) {
                return $result;
            }

            if ($ends->isFuture()) {
                throw new DomainException('The booking has not ended yet.');
            }

            if (! $result['transfer']) {
                $stripe = new StripeClient((string) config('services.stripe.secret'));
                $result['transfer'] = $this->transfer($stripe, $booking, $payment, $share);
                $payment->stripe_transfer_id = $result['transfer'];
                $payment->save();
            }

            if ($booking->status !== 'completed') {
                $booking->update(['status' => 'completed']);
            }

            return $result;
        });
    }

    private function transfer(StripeClient $stripe, Booking $booking, Payment $payment, int $share): string
    {
        $total = (int) $payment->stripe_usd_cents;
        if ($payment->payment_method !== 'online' || $share <= 0 || ! str_starts_with((string) $payment->transaction_reference, 'cs_test_')) {
            throw new DomainException('The booking needs a valid paid Sandbox checkout.');
        }

        $session = $stripe->checkout->sessions->retrieve($payment->transaction_reference);
        if ($session->livemode !== false || $session->payment_status !== 'paid' || $session->currency !== 'usd'
            || $session->amount_total !== $total || ($session->metadata->convene_payment_id ?? null) !== (string) $payment->id
            || ! is_string($session->payment_intent)) {
            throw new DomainException('Stripe payment verification failed.');
        }

        $intent = $stripe->paymentIntents->retrieve($session->payment_intent);
        if (! is_string($intent->latest_charge)) {
            throw new DomainException('Stripe has no source charge for this payment.');
        }

        $charge = $stripe->charges->retrieve($intent->latest_charge);
        if ($charge->livemode !== false || ! $charge->paid || ! $charge->captured || $charge->currency !== 'usd'
            || $charge->amount_captured !== $total || $charge->disputed || $charge->amount_refunded > 0) {
            throw new DomainException('The source charge is ineligible for transfer.');
        }

        $destination = (string) config('services.stripe.sandbox_owner_account');
        $group = ($charge->transfer_group ?? null) ?: 'convene-sandbox-payment-'.$payment->id;
        $existing = $stripe->transfers->all(['transfer_group' => $group, 'limit' => 2]);
        if ($existing->data) {
            $transfer = $existing->data[0];
            if (count($existing->data) !== 1 || $transfer->livemode !== false || $transfer->destination !== $destination
                || $transfer->currency !== 'usd' || $transfer->amount !== $share || $transfer->source_transaction !== $charge->id
                || $transfer->reversed || $transfer->amount_reversed > 0) {
                throw new DomainException('An existing transfer needs reconciliation.');
            }

            return $transfer->id;
        }

        return $stripe->transfers->create([
            'amount' => $share,
            'currency' => 'usd',
            'destination' => $destination,
            'source_transaction' => $charge->id,
            'transfer_group' => $group,
            'metadata' => ['convene_booking_id' => (string) $booking->id],
        ], ['idempotency_key' => 'convene-sandbox-release-'.$payment->id])->id;
    }
}
