@extends('layouts.owner')

@section('title', __('My profile'))
@section('hide-layout-heading', '1')

@section('content')
    <div class="admin-record dar-admin-profile">
        <header class="dar-admin-profile-heading">
            <p>{{ __('Venue partner account') }}</p>
            <x-admin.title-row>
                <h1>{{ __('My profile') }}</h1>
            </x-admin.title-row>
        </header>

        @if (session('success'))
            <p role="status">{{ __(session('success')) }}</p>
        @endif

        <form class="admin-edit-form" action="{{ route('owner.profile.update') }}" method="POST">
            @csrf
            @method('PATCH')

            <div class="dar-profile-field">
                <label for="profile-name">{{ __('Full name') }}</label>
                <input id="profile-name" name="name" autocomplete="name" value="{{ old('name', $user->name) }}"
                       required maxlength="255" @error('name') aria-invalid="true" aria-describedby="profile-name-error" @enderror>
                @error('name')
                    <p id="profile-name-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="dar-profile-field">
                <label for="profile-email">{{ __('Email address') }}</label>
                <input id="profile-email" name="email" type="email" autocomplete="email" value="{{ old('email', $user->email) }}"
                       required maxlength="255" @error('email') aria-invalid="true" aria-describedby="profile-email-error" @enderror>
                @error('email')
                    <p id="profile-email-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="dar-profile-field">
                <label for="profile-phone">{{ __('Phone number') }}</label>
                <input id="profile-phone" name="phone" type="tel" autocomplete="tel" value="{{ old('phone', $user->phone) }}"
                       maxlength="10" placeholder="079XXXXXXX" required @error('phone') aria-invalid="true" aria-describedby="profile-phone-error" @enderror>
                @error('phone')
                    <p id="profile-phone-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            @if ($user->created_at)
                <p class="dashboard-note">{{ __('Member since') }} {{ $user->created_at->format('M Y') }}</p>
            @endif

            <x-admin.edit-actions :back-url="route('owner.dashboard')" back-label="{{ __('Cancel') }}" save-label="{{ __('Save changes') }}" />
        </form>
    </div>
@endsection
