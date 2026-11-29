@extends('layouts.auth')

@section('title', __('Forgot password'))

@section('auth-form')
        <h1>{{ __('Forgot password') }}</h1>
        <p>{{ __('Enter your email to request a password reset link.') }}</p>

        @if (session('status'))
            <p role="status">{{ __(session('status')) }}</p>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf

            <div>
                <label for="email">{{ __('Email') }}</label>
                <input id="email" name="email" type="email"
                       value="{{ old('email') }}" autocomplete="email"
                       maxlength="255" required>

                @error('email')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="auth-submit" data-pending-label="Sending…">
                {{ __('Send reset link') }}
            </button>
        </form>

        <a href="{{ route('login') }}">{{ __('Back to sign in') }}</a>
@endsection

@push('scripts')
    <script src="{{ asset('js/auth-submit.js') }}" defer></script>
@endpush
