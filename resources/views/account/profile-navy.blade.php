@extends('layouts.users')

@section('title', __('My profile'))

{{-- Account overview. Replaces account/personal-details.blade.php for ProfileController@edit
     (that file has uncommitted edits by someone else). No profile photo or initials by design.
     Fields are the real ones: name and phone (account.personal-details.update), email
     (account.email.update, needs the current password), password (account.password.update)
     and, for organizers, delete account (account.destroy). --}}

@php
    $money = fn (float $v) => number_format($v, $v >= 1000 ? 0 : 2);
    $isOrganizer = $user->role === 'organizer';
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-profile-navy.css') }}?v={{ @filemtime(public_path('css/convene-profile-navy.css')) }}">
@endpush

@section('content')
<div class="npf" data-profile>
    {{-- ================= LEFT: navy overview ================= --}}
    <aside class="npf-left" aria-label="{{ __('Account overview') }}">
        <div class="npf-id">
            <p class="npf-eyebrow">{{ __('My profile') }}</p>
            <h1 class="npf-name" data-display-name>{{ $user->name }}</h1>
            <p class="npf-email" data-display-email>{{ $user->email }}</p>
        </div>

        <dl class="npf-stats">
            <div><dd>{{ $stats['bookings'] }}</dd><dt>{{ __('Bookings') }}</dt></div>
            <div><dd>{{ $stats['upcoming'] }}</dd><dt>{{ __('Upcoming bookings') }}</dt></div>
            <div><dd>{{ $stats['reviews'] }}</dd><dt>{{ __('Reviews written') }}</dt></div>
            <div><dd>{{ $money($stats['spent']) }}</dd><dt>{{ __('JOD spent') }}</dt></div>
        </dl>

        <nav class="npf-links" aria-label="{{ __('Quick links') }}">
            @if (Route::has('my-bookings.index'))
                <a href="{{ route('my-bookings.index') }}"><i data-lucide="calendar-check"></i><span>{{ __('My bookings') }}</span><i data-lucide="chevron-right"></i></a>
            @endif
            @if (Route::has('account.favourites.index'))
                <a href="{{ route('account.favourites.index') }}"><i data-lucide="heart"></i><span>{{ __('Favourites') }} <b>{{ $stats['favourites'] }}</b></span><i data-lucide="chevron-right"></i></a>
            @endif
            @if ($stats['waiting'] > 0 && Route::has('my-bookings.index'))
                <a href="{{ route('my-bookings.index') }}" class="npf-links__alert"><i data-lucide="star"></i><span>{{ __($stats['waiting'] === 1 ? ':count event is waiting for your review' : ':count events are waiting for your review', ['count' => $stats['waiting']]) }}</span><i data-lucide="chevron-right"></i></a>
            @endif
        </nav>
    </aside>

    {{-- ================= RIGHT: ivory details ================= --}}
    <section class="npf-right" aria-label="{{ __('Your details') }}">
        @if (session('status'))
            <p class="npf-sr" role="status" data-toast-source>{{ __(session('status')) }}</p>
        @endif

        <h2 class="npf-label">{{ __('Your details') }}</h2>

        {{-- Name --}}
        <form class="npf-row" method="POST" action="{{ route('account.personal-details.update') }}" data-edit-row="details">
            @csrf
            @method('PATCH')
            <span class="npf-row__label"><i data-lucide="user"></i> {{ __('Full name') }}</span>
            <span class="npf-row__value" data-value>{{ $user->name }}</span>
            <span class="npf-row__field" hidden data-field>
                <label class="npf-sr" for="npf-name">{{ __('Full name') }}</label>
                <input id="npf-name" name="name" type="text" value="{{ old('name', $user->name) }}" maxlength="255" required autocomplete="name">
            </span>
            <input type="hidden" name="phone" value="{{ $user->phone }}" data-keep>
            <button type="button" class="npf-icon" data-edit aria-label="{{ __('Edit full name') }}" title="{{ __('Edit') }}"><i data-lucide="pen"></i></button>
            <button type="submit" class="npf-icon npf-icon--save" data-save hidden aria-label="{{ __('Save full name') }}" title="{{ __('Save') }}"><i data-lucide="check"></i></button>
            <p class="npf-error" role="alert" data-error @error('name') @else hidden @enderror>@error('name'){{ $message }}@enderror</p>
        </form>

        {{-- Email (the existing route asks for the current password) --}}
        <form class="npf-row" method="POST" action="{{ route('account.email.update') }}" data-edit-row="email">
            @csrf
            @method('PATCH')
            <span class="npf-row__label"><i data-lucide="mail"></i> {{ __('Email') }}</span>
            <span class="npf-row__value" data-value>{{ $user->email }}</span>
            <span class="npf-row__field" hidden data-field>
                <label class="npf-sr" for="npf-email">{{ __('Email') }}</label>
                <input id="npf-email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" required autocomplete="email">
                <label class="npf-sr" for="npf-email-password">{{ __('Current password') }}</label>
                <input id="npf-email-password" name="current_password" type="password" placeholder="{{ __('Current password to confirm') }}" required autocomplete="current-password">
            </span>
            <button type="button" class="npf-icon" data-edit aria-label="{{ __('Edit email') }}" title="{{ __('Edit') }}"><i data-lucide="pen"></i></button>
            <button type="submit" class="npf-icon npf-icon--save" data-save hidden aria-label="{{ __('Save email') }}" title="{{ __('Save') }}"><i data-lucide="check"></i></button>
            <p class="npf-error" role="alert" data-error hidden></p>
        </form>

        {{-- Phone --}}
        <form class="npf-row" method="POST" action="{{ route('account.personal-details.update') }}" data-edit-row="details">
            @csrf
            @method('PATCH')
            <span class="npf-row__label"><i data-lucide="phone"></i> {{ __('Phone') }}</span>
            <span class="npf-row__value" data-value data-empty="{{ __('Not added') }}">{{ $user->phone ?: 'Not added' }}</span>
            <span class="npf-row__field" hidden data-field>
                <label class="npf-sr" for="npf-phone">{{ __('Phone') }}</label>
                <input id="npf-phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" maxlength="20" autocomplete="tel" inputmode="tel">
            </span>
            <input type="hidden" name="name" value="{{ $user->name }}" data-keep>
            <button type="button" class="npf-icon" data-edit aria-label="{{ __('Edit phone') }}" title="{{ __('Edit') }}"><i data-lucide="pen"></i></button>
            <button type="submit" class="npf-icon npf-icon--save" data-save hidden aria-label="{{ __('Save phone') }}" title="{{ __('Save') }}"><i data-lucide="check"></i></button>
            <p class="npf-error" role="alert" data-error @error('phone') @else hidden @enderror>@error('phone'){{ $message }}@enderror</p>
        </form>

        <div class="npf-row npf-row--static">
            <span class="npf-row__label"><i data-lucide="calendar"></i> {{ __('Member since') }}</span>
            <span class="npf-row__value">{{ $user->created_at?->locale(app()->getLocale())->translatedFormat('j F Y') ?? '—' }}</span>
        </div>

        <h2 class="npf-label">{{ __('Security') }}</h2>

        <div class="npf-row npf-row--password" data-password-row>
            <span class="npf-row__label"><i data-lucide="lock"></i> {{ __('Password') }}</span>
            <span class="npf-row__value" aria-label="{{ __('Hidden') }}">••••••••</span>
            <button type="button" class="npf-pill" data-password-toggle aria-expanded="false" aria-controls="npf-password-form">{{ __('Change') }}</button>

            <form id="npf-password-form" class="npf-subform" method="POST" action="{{ route('account.password.update') }}" data-password-form
                  @unless ($errors->hasAny(['current_password', 'password', 'password_confirmation'])) hidden @endunless>
                @csrf
                @method('PATCH')
                <label><span>{{ __('Current password') }}</span>
                    <input name="current_password" type="password" autocomplete="current-password" required></label>
                <label><span>{{ __('New password') }}</span>
                    <input name="password" type="password" autocomplete="new-password" required></label>
                <label><span>{{ __('Confirm new password') }}</span>
                    <input name="password_confirmation" type="password" autocomplete="new-password" required></label>
                <p class="npf-hint">{{ __('At least 8 characters, with upper and lower case letters and a symbol.') }}</p>
                <p class="npf-error" role="alert" data-error @unless ($errors->hasAny(['current_password', 'password'])) hidden @endunless>{{ $errors->first('current_password') ?: $errors->first('password') }}</p>
                <div class="npf-subform__actions">
                    <button type="button" class="npf-pill" data-password-toggle>{{ __('Cancel') }}</button>
                    <button type="submit" class="npf-pill npf-pill--dark"><i data-lucide="check"></i> {{ __('Change password') }}</button>
                </div>
            </form>
        </div>

        @if ($isOrganizer && Route::has('account.destroy'))
            <div class="npf-row npf-row--danger" data-delete-row>
                <span class="npf-row__label"><i data-lucide="trash-2"></i> {{ __('Delete account') }}</span>
                <span class="npf-row__value">{{ __('Permanently close your account. You will be signed out right away.') }}</span>
                <button type="button" class="npf-pill npf-pill--red" data-delete-toggle aria-expanded="false" aria-controls="npf-delete-form">{{ __('Delete') }}</button>

                <form id="npf-delete-form" class="npf-subform" method="POST" action="{{ route('account.destroy') }}"
                      data-confirm-title="Delete your account?" data-confirm="{{ __('Your account will be closed and you will be signed out. This can\'t be undone.') }}" data-confirm-button="Delete account"
                      @unless ($errors->deleteAccount->any()) hidden @endunless>
                    @csrf
                    @method('DELETE')
                    <label><span>{{ __('Current password') }}</span>
                        <input name="current_password" type="password" autocomplete="current-password" required></label>
                    @if ($errors->deleteAccount->any())
                        <p class="npf-error" role="alert">{{ $errors->deleteAccount->first() }}</p>
                    @endif
                    <div class="npf-subform__actions">
                        <button type="button" class="npf-pill" data-delete-toggle>{{ __('Cancel') }}</button>
                        <button type="submit" class="npf-pill npf-pill--red-solid"><i data-lucide="trash-2"></i> {{ __('Delete my account') }}</button>
                    </div>
                </form>
            </div>
        @endif
    </section>

    <p class="npf-toast" role="status" aria-live="polite" data-toast hidden></p>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/vendor/lucide.min.js') }}"></script>
    <script src="{{ asset('js/convene-profile-navy.js') }}?v={{ @filemtime(public_path('js/convene-profile-navy.js')) }}" defer></script>
@endpush
