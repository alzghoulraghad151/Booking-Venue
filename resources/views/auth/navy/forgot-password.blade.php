@extends('auth.navy.layout')

@section('title', __('Forgot password'))

@section('auth-body')
    <h1 class="nau-title">{{ __('Forgot password') }}</h1>
    <p class="nau-sub">{{ __('Enter your email and we will send you a link to reset your password.') }}</p>

    @if (session('status'))
        <p class="nau-status" role="status"><i data-lucide="circle-check"></i> {{ __(session('status')) }}</p>
    @endif

    <form class="nau-form" method="POST" action="{{ route('password.email') }}" novalidate data-auth-form>
        @csrf
        <div class="nau-field @error('email') has-error @enderror">
            <label for="email">{{ __('Email') }}</label>
            <div class="nau-input"><i data-lucide="mail"></i>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required
                       @error('email') aria-invalid="true" @enderror aria-describedby="email-error"></div>
            <p class="nau-error" id="email-error" role="alert" @error('email') @else hidden @enderror>@error('email'){{ $message }}@enderror</p>
        </div>
        <button type="submit" class="nau-btn" data-pending-label="{{ __('Sending…') }}">{{ __('Send reset link') }}</button>
    </form>

    <p class="nau-switch">{{ __('Remembered it?') }} <a href="{{ route('login') }}">{{ __('Back to sign in') }}</a></p>
@endsection
