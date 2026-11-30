<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Space;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;


class AvailabilityService
{
    public function hasConfirmedOverlap(int $spaceId, CarbonInterface $start, CarbonInterface $end, ?int $exceptBookingId = null): bool
    {
        return $this->confirmedOverlaps($spaceId, $start, $end)
            ->when($exceptBookingId !== null, fn ($query) => $query->where('bookings.id', '!=', $exceptBookingId))
            // A locking read sees confirmations committed while waiting for the space lock.
            ->sharedLock()
            ->first(['booking_details.id']) !== null;
    }

    public function bookedMinutes(int $spaceId, CarbonInterface $day): array
    {
        $start = $day->getTimestamp();
        $end = $day->copy()->addDay();

        return $this->confirmedOverlaps($spaceId, $day, $end)
            ->orderBy('booking_details.start_at')
            ->get(['booking_details.start_at', 'booking_details.end_at'])
            ->map(fn (BookingDetail $detail) => [
                max(0, (int) floor(($detail->start_at->getTimestamp() - $start) / 60)),
                min(1440, (int) ceil(($detail->end_at->getTimestamp() - $start) / 60)),
            ])
            ->all();
    }

    private function confirmedOverlaps(int $spaceId, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return BookingDetail::query()
            ->join('bookings', 'bookings.id', '=', 'booking_details.booking_id')
            ->where('booking_details.space_id', $spaceId)
            ->where('booking_details.start_at', '<', $end->copy()->utc())
            ->where('booking_details.end_at', '>', $start->copy()->utc())
            ->where('bookings.status', 'confirmed');
    }

    public function confirm(int $bookingId, int $ownerId): ?string
    {
        return DB::transaction(function () use ($bookingId, $ownerId): ?string {
            $booking = Booking::query()->lockForUpdate()->findOrFail($bookingId);
            $booking->load(['venue', 'details.space', 'details.spaceLayout', 'details.package']);

            $venue = $booking->venue;

          
            abort_unless($venue && (int) $venue->owner_id === $ownerId, 404);

            if ($booking->status !== 'pending') {
                return 'Only pending bookings can be confirmed.';
            }

            if ($venue->trashed() || $venue->status !== 'approved' || ! $venue->is_active_by_owner) {
                return 'The venue is not approved or is currently unavailable.';
            }

            if ($booking->details->isEmpty()) {
                return 'This booking has no details to confirm.';
            }

           
            Space::query()
                ->whereIn('id', $booking->details->pluck('space_id')->unique())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($booking->details as $detail) {
                $failure = $this->validateDetail($booking, $detail);

                if ($failure !== null) {
                    return $failure;
                }
            }

            $booking->update(['status' => 'confirmed']);

            return null;
        }, 3);
    }

    private function validateDetail(Booking $booking, BookingDetail $detail): ?string
    {
        $space = $detail->space;
        $layout = $detail->spaceLayout;
        $package = $detail->package;
        $name = $space?->name ?? 'space #'.$detail->space_id;

        if (! $space || (int) $space->venue_id !== (int) $booking->venue_id) {
            return "The space for this booking does not belong to the venue.";
        }

        if ($space->status !== 'active') {
            return "{$name} is not available for booking ({$space->status}).";
        }

        if ($detail->end_at <= $detail->start_at) {
            return "{$name} has an invalid time range.";
        }

        if (! $layout || (int) $layout->space_id !== (int) $space->id) {
            return "The selected layout does not belong to {$name}.";
        }

        if ($detail->guest_count !== null && ($detail->guest_count > $layout->capacity || $detail->guest_count > $space->capacity)) {
            return "The guest count exceeds the capacity of {$name} / its layout.";
        }

        if (! $layout->eventTypes()->whereKey($detail->event_type_id)->exists()) {
            return "The selected layout of {$name} does not support this event type.";
        }

        if ($detail->pricing_type === 'package') {
            if (! $package) {
                return "{$name} is booked with a package that no longer exists.";
            }

            if (! $package->is_active) {
                return "The package '{$package->name}' is not active.";
            }

            if ((int) $package->owner_id !== (int) $booking->venue->owner_id) {
                return "The package '{$package->name}' does not belong to this venue owner.";
            }

            if (($detail->guest_count !== null && ($detail->guest_count < $package->min_guests || $detail->guest_count > $package->max_guests))
                || ($detail->guest_count === null && $package->min_guests > min($space->capacity, $layout->capacity))) {
                return "The guest count is outside the range of the package '{$package->name}'.";
            }

            if ($package->eventTypes()->exists()
                && ! $package->eventTypes()->whereKey($detail->event_type_id)->exists()) {
                return "The package '{$package->name}' does not support this event type.";
            }
        }

        if ($this->hasConfirmedOverlap($detail->space_id, $detail->start_at, $detail->end_at, $booking->getKey())) {
            return "{$name} is already booked (confirmed) for the requested time.";
        }

        return null;
    }
}
