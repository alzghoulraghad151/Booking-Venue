<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\StripeBookingCheckout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MyBookingController extends Controller
{
    public function index(Request $request, StripeBookingCheckout $checkout): View
    {
        if ($request->query('checkout') === 'submitted') {
            $checkout->reconcileReturnedPayments((int) $request->user()->getKey());
        }

        // The ledger filters on the client, so it needs every booking of this customer at once.
        $bookings = Booking::query()
            ->where('customer_id', $request->user()->getKey())
            ->withExists(['payments as has_paid_payment' => fn ($payments) => $payments->where('status', 'paid')])
            ->with([
                'venue',
                'review',
                'details' => fn ($details) => $details->orderBy('start_at')->orderBy('id'),
                'details.space',
                'details.spaceLayout',
                'details.eventType',
                'details.package',
            ])
            ->latest()
            ->orderByDesc('id')
            ->get();

        return view('users.bookings.ledger-navy', ['bookings' => $bookings]);
    }

    /**
     * A customer may cancel their own booking while it is pending or confirmed,
     * not yet paid, and still in the future.
     */
    public function cancel(Request $request, int $booking): RedirectResponse
    {
        DB::transaction(function () use ($request, $booking): void {
            $ownedBooking = Booking::query()
                ->where('customer_id', $request->user()->getKey())
                ->lockForUpdate()
                ->findOrFail($booking);

            $startsAt = $ownedBooking->details()->min('start_at');

            if (! in_array($ownedBooking->status, ['pending', 'confirmed'], true)
                || $ownedBooking->payments()->where('status', 'paid')->exists()
                || ($startsAt && now()->greaterThanOrEqualTo($startsAt))) {
                throw ValidationException::withMessages([
                    'booking' => 'This booking can no longer be cancelled here. Please contact the venue.',
                ]);
            }

            $ownedBooking->update(['status' => 'cancelled']);
        });

        return to_route('my-bookings.index')->with('success', 'Your booking was cancelled.');
    }
}
