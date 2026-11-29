@extends('layouts.account')

@section('title', __('My profile'))
@section('content-class', 'account-profile')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/personal-details.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/personal-details.js') }}" defer></script>
@endpush

@section('account-content')
    <header class="profile-intro">
        <h1>{{ __('My profile') }}</h1>
        <p>{{ __('Manage your photo and contact details.') }}</p>
    </header>

    @if (session('status'))
        <p class="profile-status" role="status">{{ __(session('status')) }}</p>
    @endif

    <section class="profile-panel profile-photo" aria-labelledby="profile-photo-heading">

        @if ($user->profile_photo_url)
            <img src="{{ $user->profile_photo_url }}"
                 alt="{{ __('Profile photo') }}" width="96" height="96">
        @else
            <span class="profile-avatar-placeholder" aria-hidden="true">
                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}
            </span>
        @endif

        <div class="profile-photo-copy">
            <h2 id="profile-photo-heading">{{ __('Profile photo') }}</h2>
            <p>{{ __('Use a JPG, PNG, or WebP image.') }}</p>
            <div class="profile-photo-actions">
                <form method="POST"
                      action="{{ route('account.profile-photo.update') }}"
                      enctype="multipart/form-data">
                    @csrf

                    <input id="photo" name="photo" type="file"
                           accept="image/jpeg,image/png,image/webp" hidden>

                    <button type="button" id="choose-profile-photo">
                        {{ $user->profile_photo_url ? 'Change photo' : 'Upload photo' }}
                    </button>

                    @error('photo')
                        <p role="alert">{{ $message }}</p>
                    @enderror
                </form>

                @if ($user->profile_photo_url)
                    <form method="POST" action="{{ route('account.profile-photo.destroy') }}">
                        @csrf
                        @method('DELETE')

                        <button type="submit">{{ __('Delete photo') }}</button>
                    </form>
                @endif
            </div>
        </div>
    </section>

    <form class="profile-panel profile-fields" aria-labelledby="contact-details-heading" method="POST"
          action="{{ route('account.personal-details.update') }}">
        @csrf
        @method('PATCH')

        <h2 id="contact-details-heading">{{ __('Contact details') }}</h2>

        <div>
            <label for="name">{{ __('Full name') }}</label>
            <input id="name" name="name" type="text"
                   value="{{ old('name', $user->name) }}"
                   autocomplete="name" maxlength="255" required>

            @error('name')
                <p role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="phone">{{ __('Phone number') }}</label>
            <input id="phone" name="phone" type="tel"
                   value="{{ old('phone', $user->phone) }}"
                   autocomplete="tel" maxlength="20">

            @error('phone')
                <p role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="profile-email-field">
            <label for="display-email">{{ __('Email address') }}</label>

            <div class="account-email-row">
                <input id="display-email" type="email"
                       value="{{ $user->email }}" readonly>

                <button type="button" id="edit-email" aria-label="{{ __('Edit email address') }}">
                    {{ __('Edit') }}
                </button>
            </div>
        </div>

        <div class="profile-save-row">
            <button type="submit">{{ __('Save changes') }}</button>
        </div>
    </form>

    <dialog id="email-dialog" class="site-dialog" aria-labelledby="email-dialog-title"
            @if ($errors->has('email') || $errors->has('current_password'))
                data-show-errors
            @endif>
        <header class="site-dialog__header">
            <h2 id="email-dialog-title">{{ __('Change email address') }}</h2>
        </header>

        <form class="site-dialog__body" method="POST" action="{{ route('account.email.update') }}">
            @csrf
            @method('PATCH')

            <div>
                <label for="email">{{ __('New email address') }}</label>
                <input id="email" name="email" type="email"
                       value="{{ old('email') }}" autocomplete="email"
                       maxlength="255" required autofocus>

                @error('email')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="current_password">{{ __('Current password') }}</label>
                <input id="current_password" name="current_password" type="password"
                       autocomplete="current-password" required>

                @error('current_password')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="profile-dialog-actions">
                <button type="button" id="cancel-email">{{ __('Cancel') }}</button>
                <button type="submit">{{ __('Save email') }}</button>
            </div>
        </form>
    </dialog>
@endsection
