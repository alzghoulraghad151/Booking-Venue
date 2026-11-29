<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Space;
use App\Models\Venue;
use App\Services\DashboardFinancials;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OwnerDashboardController extends Controller
{
    public function index(Request $request, DashboardFinancials $financials): View
    {
        $ownerId = (int) $request->user()->getKey();
        $venues = Venue::query()->where('owner_id', $ownerId);
        $venueIds = (clone $venues)->select('id');

        $spaces = Space::query()->whereIn('venue_id', clone $venueIds);
        $bookings = Booking::query()->whereIn('venue_id', clone $venueIds);

        return view('owner.dashboard', [
            'totalVenues' => (clone $venues)->count(),
            'totalSpaces' => (clone $spaces)->count(),
            'activeSpaces' => $spaces->where('status', 'active')->count(),
            'totalBookings' => (clone $bookings)->count(),
            'pendingBookings' => (clone $bookings)->where('status', 'pending')->count(),
            'pendingVenues' => (clone $venues)->where('status', 'pending')->count(),
            'recentBookings' => $bookings->with(['venue', 'customer'])
                ->latest()
                ->orderByDesc('id')
                ->limit(6)
                ->get(),
            'venuesAwaitingReview' => $venues->where('status', 'pending')
                ->latest()
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
        ] + $financials->forDashboard($ownerId));
    }
}
