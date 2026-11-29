@extends('layouts.auth')

@section('title', __('Create an account'))

@section('auth-form')
        <h1>{{ __('Create an account') }}</h1>

        <form method="POST" action="{{ route('register.store') }}">
            @csrf

            <div>
                <label for="name">{{ __('Name') }}</label>
                <input id="name" name="name" type="text"
                       value="{{ old('name') }}" autocomplete="name" required>

                @error('name')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email">{{ __('Email') }}</label>
                <input id="email" name="email" type="email"
                       value="{{ old('email') }}" autocomplete="email" required>

                @error('email')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
    <label for="phone">{{ __('Phone number') }}</label>
    <input id="phone" name="phone" type="tel"
           value="{{ old('phone') }}" autocomplete="tel"
           maxlength="20" required>

    @error('phone')
        <p role="alert">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="password">{{ __('Password') }}</label>
    <input id="password" name="password" type="password"
           autocomplete="new-password" minlength="8" maxlength="64"
           aria-describedby="password-rules" required>

    <ul id="password-rules" class="password-rules grid-cols-2">
        <li data-rule="length">{{ __('At least 8 characters') }}</li>
        <li data-rule="uppercase">{{ __('At least one uppercase letter') }}</li>
        <li data-rule="lowercase">{{ __('At least one lowercase letter') }}</li>
        <li data-rule="symbol">At least one symbol, such as !, @, or #</li>
    </ul>

    @error('password')
        <p role="alert">{{ $message }}</p>
    @enderror
</div>

            <div>
                <label for="password_confirmation">{{ __('Confirm password') }}</label>
                <input id="password_confirmation" name="password_confirmation"
                       type="password" autocomplete="new-password" required>

                @error('password_confirmation')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

           <button type="submit" class="auth-submit" data-pending-label="Creating account…">
    {{ __('Create account') }}
</button>
        </form>

        <a href="{{ route('login') }}">{{ __('Back to sign in') }}</a>
@endsection

@push('scripts')
    <script src="{{ asset('js/auth-submit.js') }}" defer></script>
    <script src="{{ asset('js/register.js') }}" defer></script>
@endpush
