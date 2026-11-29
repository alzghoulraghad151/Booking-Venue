@extends('auth.navy.layout')

@section('title', __('Sign in'))

@section('auth-body')
    <h1 class="nau-title">{{ __('Sign in') }}</h1>
    <p class="nau-sub">{{ __('Welcome back. Sign in to book and manage your events.') }}</p>

    @if (session('status'))
        <p class="nau-status" role="status"><i data-lucide="circle-check"></i> {{ __(session('status')) }}</p>
    @endif

    <form class="nau-form" method="POST" action="{{ route('login.store') }}" novalidate data-auth-form>
        @csrf

        <div class="nau-field @error('email') has-error @enderror">
            <label for="email">{{ __('Email') }}</label>
            <div class="nau-input"><i data-lucide="mail"></i>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror></div>
            @error('email')<p class="nau-error" id="email-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <div class="nau-field @error('password') has-error @enderror">
            <div class="nau-label-row">
                <label for="password">{{ __('Password') }}</label>
                @if (Route::has('password.request'))
                    <a class="nau-link" href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
                @endif
            </div>
            <div class="nau-input"><i data-lucide="lock"></i>
                <input id="password" name="password" type="password" autocomplete="current-password" required
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button type="button" class="nau-eye" data-eye="password" aria-label="{{ __('Show password') }}" aria-pressed="false"><i data-lucide="eye"></i></button>
            </div>
            @error('password')<p class="nau-error" id="password-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="nau-btn" data-pending-label="{{ __('Signing in…') }}">{{ __('Sign in') }}</button>
    </form>

    @if (Route::has('register'))
        <p class="nau-switch">{{ __('New to Convene?') }} <a href="{{ route('register') }}">{{ __('Create an account') }}</a></p>
    @endif
@endsection
