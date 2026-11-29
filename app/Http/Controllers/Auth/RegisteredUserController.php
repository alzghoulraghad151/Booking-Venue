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
        User::create($request->validated());

        return redirect()
            ->route('login')
            ->with('status', 'Account created. You can now sign in.');
    }
}