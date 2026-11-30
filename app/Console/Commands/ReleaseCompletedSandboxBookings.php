<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Services\SandboxBookingPayout;
use DomainException;
use Illuminate\Console\Command;
use Stripe\Exception\ApiErrorException;

class ReleaseCompletedSandboxBookings extends Command
{
    protected $signature = 'bookings:release-completed-sandbox';

    protected $description = 'Release unreleased Stripe Sandbox payments for completed bookings';

    public function handle(SandboxBookingPayout $payout): int
    {
        if (! $payout->isConfigured()) {
            return self::SUCCESS;
        }

        $eligible = Booking::query()
            ->where('status', 'completed')
            ->whereRelation('venue.owner', 'email', config('services.stripe.sandbox_owner_email'))
            ->whereHas('payments', fn ($query) => $query->where('status', 'paid')
                ->where('payment_method', 'online')
                ->whereNotNull('stripe_usd_cents')
                ->whereNotNull('transaction_reference')
                ->whereNull('stripe_transfer_id'));

        $failed = false;
        foreach ($eligible->select('id')->lazyById() as $booking) {
            try {
                $payout->process($booking->id, release: true);
                $this->info("Released Sandbox payout for booking #{$booking->id}.");
            } catch (DomainException|ApiErrorException $exception) {
                $failed = true;
                $message = $exception instanceof ApiErrorException
                    ? 'Stripe request failed with HTTP '.$exception->getHttpStatus().'.'
                    : $exception->getMessage();
                $this->warn("Booking #{$booking->id} payout remains unreleased. {$message}");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
