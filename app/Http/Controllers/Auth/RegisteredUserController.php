<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.navy.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $isOwner = $request->validated('account_type') === 'venue_owner';

        $user = new User;
        $user->fill($request->safe()->only(['name', 'email', 'password', 'phone']));

        // Role and status are set here by the server, never taken from the form directly.
        // A venue owner waits for an admin to approve the account before they can sign in.
        $user->role = $isOwner ? 'venue_owner' : 'organizer';
        $user->status = $isOwner ? 'pending' : 'active';
        $user->save();

        return redirect()
            ->route('login')
            ->with('status', $isOwner
                ? 'Your venue owner account was created and is waiting for admin approval. You can sign in once it is approved.'
                : 'Account created. You can now sign in.');
    }
}
