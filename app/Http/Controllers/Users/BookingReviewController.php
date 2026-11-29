<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Review rules for customers:
 * - a review can only be created for the customer's own booking once it is completed and paid;
 * - one review per booking;
 * - a review cannot be edited (update always answers 403);
 * - the customer who owns the booking may delete its review.
 */
class BookingReviewController extends Controller
{
    public function store(Request $request, int $booking): RedirectResponse
    {
        $customerId = $request->user()->getKey();

        $review = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            DB::transaction(function () use ($booking, $customerId, $review) {
                $ownedBooking = Booking::query()
                    ->where('customer_id', $customerId)
                    ->lockForUpdate()
                    ->findOrFail($booking);

                if ($ownedBooking->status !== 'completed'
                    || ! $ownedBooking->payments()->where('status', 'paid')->exists()) {
                    throw ValidationException::withMessages([
                        'review' => 'You can review this booking once it is completed and paid.',
                    ]);
                }

                if ($ownedBooking->review()->exists()) {
                    throw ValidationException::withMessages([
                        'review' => 'You have already reviewed this booking.',
                    ]);
                }

                $ownedBooking->review()->create($review);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'review' => 'You have already reviewed this booking.',
            ]);
        }

        return to_route('my-bookings.index')->with('success', __('Thank you, your review is published.'));
    }

    public function update(): never
    {
        abort(403, 'Reviews cannot be edited. You can delete your review instead.');
    }

    public function destroy(Request $request, int $booking): RedirectResponse
    {
        $ownedBooking = Booking::query()
            ->where('customer_id', $request->user()->getKey())
            ->findOrFail($booking);

        $review = $ownedBooking->review()->first();
        abort_unless($review, 404);
        $review->delete();

        return to_route('my-bookings.index')->with('success', __('Your review was deleted.'));
    }
}
