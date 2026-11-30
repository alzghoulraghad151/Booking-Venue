<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;



class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.navy.login');
    }



    public function store(Request $request): RedirectResponse
{
    $credentials = $request->validate([
        'email' => ['required', 'email', 'max:255'],
        'password' => ['required', 'string', 'max:255'],
    ]);

    if (!Auth::attempt($credentials + ['status' => 'active'])) {
        // Correct password but the owner account is not approved yet: tell them to wait.
        // Auth::validate only checks the password, it does not sign the user in.
        if (Auth::validate($credentials + ['status' => 'pending'])) {
            throw ValidationException::withMessages([
                'email' => 'Your venue owner account is waiting for admin approval. You can sign in once it is approved.',
            ]);
        }

        throw ValidationException::withMessages([
            'email' => 'The provided credentials do not match our records.',
        ]);
    }

    $request->session()->regenerate();

    if ($request->user()->role === 'organizer' && Route::has('my-bookings.index')) {
        return redirect()->intended(route('my-bookings.index'));
    }

    return redirect()->route(match ($request->user()->role) {
        'venue_owner' => 'owner.venues.index',
        'admin' => 'admin.dashboard',
        default => 'home',
    });
}
}