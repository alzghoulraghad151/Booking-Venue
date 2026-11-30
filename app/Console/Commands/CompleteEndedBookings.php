<?php

namespace App\Console\Commands;

use App\Models\Booking;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CompleteEndedBookings extends Command
{
    protected $signature = 'bookings:complete-ended';

    protected $description = 'Complete fully paid bookings after their final reserved space has ended';

    public function handle(): int
    {
        $now = now()->utc();
        $eligible = Booking::query()
            ->where('status', 'confirmed')
            ->whereHas('details')
            ->whereDoesntHave('details', fn ($query) => $query->whereNull('end_at')->orWhere('end_at', '>', $now))
            ->whereHas('payments', fn ($query) => $query->where('status', 'paid'));

        $completed = 0;

        foreach ((clone $eligible)->select('id')->lazyById() as $candidate) {
            $completed += DB::transaction(function () use ($eligible, $candidate): int {
                $booking = (clone $eligible)->lockForUpdate()->find($candidate->id);
                if (! $booking) {
                    return 0;
                }

                $total = (int) round($booking->details()->sum('total_price') * 100);
                $paid = (int) round($booking->payments()->where('status', 'paid')->sum('amount') * 100);
                if ($total <= 0 || $paid < $total) {
                    return 0;
                }

                $booking->update(['status' => 'completed']);

                return 1;
            }, 3);
        }

        $this->info("Completed {$completed} paid booking(s).");

        return self::SUCCESS;
    }
}
