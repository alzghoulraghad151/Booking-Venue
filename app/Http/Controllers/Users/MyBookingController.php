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
    public function index(Request $request, StripeBookingCheckout $checkout): View|RedirectResponse
    {
        $checkoutPending = false;
        if ($request->query('checkout') === 'submitted') {
            $sessionId = $request->query('session_id');
            if ($sessionId !== null && (! is_string($sessionId) || ! preg_match('/\Acs_test_[a-zA-Z0-9_]{1,240}\z/', $sessionId))) {
                return to_route('my-bookings.index');
            }

            if ($checkout->reconcileReturnedPayments((int) $request->user()->getKey(), $sessionId)) {
                return to_route('my-bookings.index')->with('status', __('Payment confirmed.'));
            }

            $checkoutPending = $sessionId !== null;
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

        return view('users.bookings.ledger-navy', compact('bookings', 'checkoutPending'));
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
