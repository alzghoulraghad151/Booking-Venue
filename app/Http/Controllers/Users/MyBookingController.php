<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingDetail;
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

        $status = $request->query('status');
        $status = in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true) ? $status : 'all';
        $sort = $request->query('sort');
        $sort = in_array($sort, ['newest', 'oldest', 'event_date'], true) ? $sort : 'newest';
        $owned = Booking::query()->where('customer_id', $request->user()->getKey());
        $paidPayment = fn ($payments) => $payments->where('status', 'paid');
        $eventDate = BookingDetail::query()->selectRaw('MIN(start_at)')
            ->whereColumn('booking_id', 'bookings.id');
        $detailsInOrder = fn ($details) => $details->orderBy('start_at')->orderBy('id');

        $statusCounts = (clone $owned)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts = [
            'all' => $statusCounts->sum(),
            'pending' => $statusCounts->get('pending', 0),
            'confirmed' => $statusCounts->get('confirmed', 0),
            'completed' => $statusCounts->get('completed', 0),
            'cancelled' => $statusCounts->get('cancelled', 0) + $statusCounts->get('rejected', 0),
        ];
        $upcoming = (clone $owned)->whereNotIn('status', ['cancelled', 'rejected'])
            ->where($eventDate, '>', now())->count();
        $spent = (float) BookingDetail::query()->whereIn('booking_id', (clone $owned)
            ->whereHas('payments', $paidPayment)->select('id'))->sum('total_price');

        $query = (clone $owned)->withExists(['payments as has_paid_payment' => $paidPayment])->with([
            'venue', 'review', 'details' => $detailsInOrder,
            'details.space', 'details.spaceLayout', 'details.eventType', 'details.package',
        ]);
        if ($status === 'cancelled') {
            $query->whereIn('status', ['cancelled', 'rejected']);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($sort === 'event_date') {
            $query->orderByRaw('COALESCE(('.$eventDate->toSql().'), bookings.created_at) DESC', $eventDate->getBindings());
        }
        $direction = $sort === 'oldest' ? 'asc' : 'desc';
        $bookings = $query->orderBy('created_at', $direction)->orderBy('id', $direction)
            ->paginate(6)->appends(['status' => $status, 'sort' => $sort]);
        if ($bookings->currentPage() > $bookings->lastPage()) {
            return redirect()->to($bookings->url($bookings->lastPage()));
        }

        $waitingCount = 0;
        $waitingBooking = null;
        if (in_array($status, ['all', 'completed'], true)) {
            $waiting = (clone $owned)->where('status', 'completed')->whereHas('payments', $paidPayment)->doesntHave('review');
            $waitingCount = (clone $waiting)->count();
            $waitingBooking = $waiting->with(['venue', 'review', 'details' => $detailsInOrder, 'details.space'])
                ->orderByRaw('COALESCE(('.$eventDate->toSql().'), bookings.created_at) DESC', $eventDate->getBindings())
                ->latest()->orderByDesc('id')->first();
        }

        return view('users.bookings.ledger-navy', compact(
            'bookings', 'status', 'sort', 'counts', 'upcoming', 'spent', 'waitingCount', 'waitingBooking', 'checkoutPending',
        ));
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
