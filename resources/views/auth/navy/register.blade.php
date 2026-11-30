@extends('auth.navy.layout')

@section('title', __('Create an account'))

{{-- One form, two client-side steps. Same field names as before (name, email, phone, password,
     password_confirmation), posted once to register.store. With server errors the step holding
     the first error opens. --}}
@php
    $step2Fields = ['password', 'password_confirmation'];
    $firstError = collect(['account_type', 'name', 'email', 'phone', 'password', 'password_confirmation'])->first(fn ($f) => $errors->has($f));
    $startStep = $firstError && in_array($firstError, $step2Fields, true) ? 2 : 1;
@endphp

@section('auth-body')
    <h1 class="nau-title">{{ __('Create an account') }}</h1>
    <p class="nau-sub">{{ __('Book business venues across Jordan in minutes.') }}</p>

    <div class="nau-progress" aria-hidden="true"><span data-progress style="width: {{ $startStep === 2 ? '100' : '50' }}%"></span></div>
    <p class="nau-stepname" data-step-label aria-live="polite">{{ $startStep === 2 ? __('Step 2 of 2 · Account') : __('Step 1 of 2 · Your details') }}</p>

    <form class="nau-form" method="POST" action="{{ route('register.store') }}" novalidate data-auth-form data-steps data-start-step="{{ $startStep }}">
        @csrf

        <fieldset class="nau-step" data-step="1" @if ($startStep !== 1) hidden @endif>
            <legend class="nau-sr">{{ __('Your details') }}</legend>

            @php($accountType = old('account_type', request('as') === 'owner' ? 'venue_owner' : 'organizer'))
            <div class="nau-field @error('account_type') has-error @enderror" role="radiogroup" aria-labelledby="account-type-label">
                <span class="nau-choice-label" id="account-type-label">{{ __('I want to') }}</span>
                <div class="nau-choices">
                    <label class="nau-choice">
                        <input type="radio" name="account_type" value="organizer" @checked($accountType === 'organizer')>
                        <span><i data-lucide="calendar-check"></i> {{ __('Book a venue') }}</span>
                    </label>
                    <label class="nau-choice">
                        <input type="radio" name="account_type" value="venue_owner" @checked($accountType === 'venue_owner')>
                        <span><i data-lucide="building-2"></i> {{ __('List my venue') }}</span>
                    </label>
                </div>
                <p class="nau-hint">{{ __('Venue owner accounts are reviewed by our team before you can sign in.') }}</p>
                <p class="nau-error" role="alert" @error('account_type') @else hidden @enderror>@error('account_type'){{ $message }}@enderror</p>
            </div>

            <div class="nau-field @error('name') has-error @enderror">
                <label for="name">{{ __('Full name') }}</label>
                <div class="nau-input"><i data-lucide="user"></i>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="255" required
                           @error('name') aria-invalid="true" @enderror aria-describedby="name-error"></div>
                <p class="nau-error" id="name-error" role="alert" @error('name') @else hidden @enderror>@error('name'){{ $message }}@enderror</p>
            </div>

            <div class="nau-field @error('email') has-error @enderror">
                <label for="email">{{ __('Email') }}</label>
                <div class="nau-input"><i data-lucide="mail"></i>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required
                           @error('email') aria-invalid="true" @enderror aria-describedby="email-error"></div>
                <p class="nau-error" id="email-error" role="alert" @error('email') @else hidden @enderror>@error('email'){{ $message }}@enderror</p>
            </div>

            <div class="nau-field @error('phone') has-error @enderror">
                <label for="phone">{{ __('Phone number') }}</label>
                <div class="nau-input"><i data-lucide="phone"></i>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" maxlength="20"
                           pattern="07[789][0-9]{7}" placeholder="07XXXXXXXX" required
                           data-pattern-message="{{ __('Enter a 10-digit phone number starting with 079, 078, or 077.') }}"
                           @error('phone') aria-invalid="true" @enderror aria-describedby="phone-error"></div>
                <p class="nau-error" id="phone-error" role="alert" @error('phone') @else hidden @enderror>@error('phone'){{ $message }}@enderror</p>
            </div>

            <button type="button" class="nau-btn" data-next>{{ __('Continue') }} <i data-lucide="arrow-right"></i></button>
        </fieldset>

        <fieldset class="nau-step" data-step="2" @if ($startStep !== 2) hidden @endif>
            <legend class="nau-sr">{{ __('Account') }}</legend>
            <button type="button" class="nau-back" data-back><i data-lucide="arrow-left"></i> {{ __('Back') }}</button>

            <div class="nau-field @error('password') has-error @enderror">
                <label for="password">{{ __('Password') }}</label>
                <div class="nau-input"><i data-lucide="lock"></i>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="64" required
                           @error('password') aria-invalid="true" @enderror aria-describedby="password-rules password-error">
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

            <div class="nau-field @error('password_confirmation') has-error @enderror">
                <label for="password_confirmation">{{ __('Confirm password') }}</label>
                <div class="nau-input"><i data-lucide="lock-keyhole"></i>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
                           aria-describedby="password_confirmation-error"></div>
                <p class="nau-error" id="password_confirmation-error" role="alert" @error('password_confirmation') @else hidden @enderror>@error('password_confirmation'){{ $message }}@enderror</p>
            </div>

            <button type="submit" class="nau-btn" data-pending-label="{{ __('Creating account…') }}">{{ __('Create account') }}</button>
        </fieldset>
    </form>

    <p class="nau-switch">{{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a></p>
@endsection
