<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Models\Venue;
use App\Services\DashboardFinancials;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(DashboardFinancials $financials): View
    {
        $totalUsers = User::count();
        $totalVenues = Venue::count();
        $totalBookings = Booking::count();
        $totalOwners = User::where('role', 'venue_owner')->count();
        $pendingVenues = Venue::where('status', 'pending')->count();
        $pendingBookings = Booking::where('status', 'pending')->count();

        $recentBookings = Booking::with('venue')
            ->latest()
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $venuesAwaitingReview = Venue::where('status', 'pending')
            ->latest()
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalUsers',
            'totalVenues',
            'totalBookings',
            'totalOwners',
            'pendingVenues',
            'pendingBookings',
            'recentBookings',
            'venuesAwaitingReview',
        ) + $financials->forDashboard());
    }
}
