@extends('auth.navy.layout')

@section('title', __('Reset password'))

@section('auth-body')
    <h1 class="nau-title">{{ __('Reset password') }}</h1>
    <p class="nau-sub">{{ __('Choose a new password for your account.') }}</p>

    <form class="nau-form" method="POST" action="{{ route('password.update') }}" novalidate data-auth-form>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="nau-field @if ($errors->has('email') || $errors->has('token')) has-error @endif">
            <label for="email">{{ __('Email') }}</label>
            <div class="nau-input"><i data-lucide="mail"></i>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required aria-describedby="email-error"></div>
            <p class="nau-error" id="email-error" role="alert" @unless ($errors->has('email') || $errors->has('token')) hidden @endunless>{{ $errors->first('email') ?: $errors->first('token') }}</p>
        </div>

        <div class="nau-field @error('password') has-error @enderror">
            <label for="password">{{ __('New password') }}</label>
            <div class="nau-input"><i data-lucide="lock"></i>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="64" required aria-describedby="password-rules password-error">
                <button type="button" class="nau-eye" data-eye="password" aria-label="{{ __('Show password') }}" aria-pressed="false"><i data-lucide="eye"></i></button>
            </div>
            <ul id="password-rules" class="nau-rules" data-rules>
                <li data-rule="length">{{ __('At least 8 characters') }}</li>
                <li data-rule="uppercase">{{ __('One uppercase letter') }}</li>
                <li data-rule="lowercase">{{ __('One lowercase letter') }}</li>
                <li data-rule="symbol">{{ __('One symbol, such as ! @ #') }}</li>
            </ul>
            <p class="nau-error" id="password-error" role="alert" @error('password') @else hidden @enderror>@error('password'){{ $message }}@enderror</p>
        </div>

        <div class="nau-field">
            <label for="password_confirmation">{{ __('Confirm new password') }}</label>
            <div class="nau-input"><i data-lucide="lock-keyhole"></i>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></div>
        </div>

        <button type="submit" class="nau-btn" data-pending-label="{{ __('Updating…') }}">{{ __('Reset password') }}</button>
    </form>

    <p class="nau-switch"><a href="{{ route('password.request') }}">{{ __('Request a new reset link') }}</a> · <a href="{{ route('login') }}">{{ __('Back to sign in') }}</a></p>
@endsection
