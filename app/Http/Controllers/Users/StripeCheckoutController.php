<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\StripeBookingCheckout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Stripe\Exception\ApiErrorException;

class StripeCheckoutController extends Controller
{
    public function __invoke(Request $request, Booking $booking, StripeBookingCheckout $checkout): RedirectResponse
    {
        try {
            $url = $checkout->start($booking, (int) $request->user()->getKey());

            return $url === null
                ? to_route('my-bookings.index')->with('status', __('Payment confirmed.'))
                : redirect()->away($url);
        } catch (ApiErrorException) {
            return to_route('my-bookings.index')->withErrors(['payment' => 'Stripe checkout is temporarily unavailable.']);
        }
    }
}
