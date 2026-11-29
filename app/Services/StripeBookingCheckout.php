<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class StripeBookingCheckout
{
    public const DEMO_USD_PER_JOD = 1.41;

    public function start(Booking $booking, int $customerId): ?string
    {
        $key = (string) config('services.stripe.secret');

        if (! str_starts_with($key, 'sk_test_') || blank(config('services.stripe.webhook_secret'))) {
            throw ValidationException::withMessages(['payment' => 'Stripe Sandbox checkout is not configured.']);
        }

        $stripe = new StripeClient($key);

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $payment = $this->preparePayment($booking, $customerId);
            if ($payment === null) {
                return null;
            }

            $url = $this->checkoutUrl($stripe, $payment);
            if ($url !== false) {
                return $url;
            }
        }

        throw ValidationException::withMessages(['payment' => 'Could not restart checkout. Please try again.']);
    }

    private function preparePayment(Booking $booking, int $customerId): ?Payment
    {
        return DB::transaction(function () use ($booking, $customerId): ?Payment {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->getKey());
            abort_unless((int) $booking->customer_id === $customerId, 404);

            if ($booking->payments()->where('status', 'paid')->exists()) {
                return null;
            }

            if ($booking->status !== 'confirmed') {
                throw ValidationException::withMessages(['payment' => 'This booking is not eligible for payment.']);
            }

            $pending = $booking->payments()->where('status', 'pending')->whereNotNull('stripe_usd_cents')->first();
            if ($pending) {
                return $pending;
            }

            $jod = $booking->details()->sum('total_price');
            $usdCents = (int) round((float) $jod * self::DEMO_USD_PER_JOD * 100);

            if ($usdCents < 50 || $usdCents > 99999999) {
                throw ValidationException::withMessages(['payment' => 'The booking total is outside the supported checkout range.']);
            }

            $payment = $booking->payments()->make([
                'amount' => $jod,
                'payment_method' => 'online',
                'status' => 'pending',
            ]);
            $payment->stripe_usd_cents = $usdCents;
            $payment->stripe_checkout_key = (string) Str::uuid();
            $payment->save();

            return $payment;
        });
    }

    // False means the attempt is closed and can safely be replaced. Null means it is paid.
    private function checkoutUrl(StripeClient $stripe, Payment $payment): string|false|null
    {
        return DB::transaction(function () use ($stripe, $payment): string|false|null {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());

            if ($payment->status === 'paid') {
                return null;
            }

            if ($payment->status !== 'pending') {
                return false;
            }

            if ($payment->transaction_reference) {
                $session = $stripe->checkout->sessions->retrieve($payment->transaction_reference);
            } else {
                if ($payment->created_at->lt(now()->subHours(23))) {
                    throw ValidationException::withMessages(['payment' => 'Stripe could not verify the previous payment attempt. Contact support before paying again.']);
                }

                $session = $stripe->checkout->sessions->create([
                    'mode' => 'payment',
                    'line_items' => [[
                        'quantity' => 1,
                        'price_data' => [
                            'currency' => 'usd',
                            'unit_amount' => (int) $payment->stripe_usd_cents,
                            'product_data' => ['name' => 'Convene booking #'.$payment->booking_id],
                        ],
                    ]],
                    'metadata' => ['convene_payment_id' => (string) $payment->getKey()],
                    'success_url' => route('my-bookings.index', ['checkout' => 'submitted']).'&session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url' => route('my-bookings.index', ['checkout' => 'cancelled']),
                ], ['idempotency_key' => 'convene-checkout-'.($payment->stripe_checkout_key ?? $payment->getKey())]);

                $payment->update(['transaction_reference' => $session->id]);
            }

            if ($session->status === 'open' && filled($session->url)) {
                return $session->url;
            }

            if ($this->recordPaid($session)) {
                return null;
            }

            if ($session->status === 'expired' && $session->payment_status === 'unpaid') {
                $payment->update(['status' => 'failed']);

                return false;
            }

            throw ValidationException::withMessages(['payment' => 'Stripe has not confirmed this payment yet. Check My Bookings again shortly.']);
        });
    }

    public function reconcileReturnedPayments(int $customerId, ?string $sessionId = null): bool
    {
        $key = (string) config('services.stripe.secret');
        if (! str_starts_with($key, 'sk_test_')) {
            return false;
        }

        $stripe = new StripeClient($key);
        $payments = Payment::query()
            ->whereIn('status', $sessionId === null ? ['pending'] : ['pending', 'paid'])
            ->whereNotNull('stripe_usd_cents')
            ->when($sessionId === null,
                fn ($query) => $query->where('transaction_reference', 'like', 'cs_test_%'),
                fn ($query) => $query->where('transaction_reference', $sessionId))
            ->whereHas('booking', fn ($booking) => $booking->where('customer_id', $customerId))
            ->lazyById();

        $paid = false;
        foreach ($payments as $payment) {
            if (! str_starts_with($payment->transaction_reference, 'cs_test_')) {
                continue;
            }

            if ($payment->status === 'paid') {
                return true;
            }

            try {
                $session = $stripe->checkout->sessions->retrieve($payment->transaction_reference);
            } catch (ApiErrorException $exception) {
                report($exception);

                continue;
            }

            if ($this->recordPaid($session)) {
                $paid = true;
            }
        }

        return $paid;
    }

    public function recordPaid(Session $session): bool
    {
        if ($session->livemode !== false || $session->payment_status !== 'paid' || $session->currency !== 'usd') {
            return false;
        }

        $id = $session->metadata->convene_payment_id ?? null;
        if (! is_string($id) || ! ctype_digit($id)) {
            return false;
        }

        return DB::transaction(function () use ($id, $session): bool {
            $payment = Payment::query()->lockForUpdate()->find($id);

            if (! $payment
                || $payment->transaction_reference !== $session->id
                || (int) $payment->stripe_usd_cents !== $session->amount_total) {
                return false;
            }

            if ($payment->status === 'pending') {
                $payment->update(['status' => 'paid', 'paid_at' => now()]);
            }

            return $payment->status === 'paid';
        });
    }
}
