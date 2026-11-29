@extends('layouts.owner')

@section('title', __('Venue Details'))
@section('hide-layout-heading', '1')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-venues.css') }}?v={{ @filemtime(public_path('css/convene-venues.css')) }}">
@endpush

@section('content')
<div class="venue-page venue-detail-page">
        <a class="admin-button admin-button--navy" href="{{ route('owner.venues.index') }}">{{ __('Back to My Venues') }}</a>

        <header class="venue-detail-heading">
            <h1>{{ $venue->name }}</h1>
            <div class="venue-detail-actions">
        <a data-edit-dialog class="admin-button admin-button--primary admin-button--page" href="{{ route('owner.venues.edit', $venue) }}">{{ __('Edit Venue') }}</a>
<form data-delete-message="Archive this venue?" data-delete-action="Archive" method="POST" action="{{ route('owner.venues.destroy', $venue) }}"
      data-confirm-title="Archive this venue?" data-confirm="It will be hidden from organizers. You can restore it later." data-confirm-button="Archive venue">
    @csrf
    @method('DELETE')

    <button class="admin-button admin-button--danger" type="submit">{{ __('Archive Venue') }}</button>
</form>
            </div>
        </header>

        <section class="venue-card">
            <h2>{{ __('Venue images') }}</h2>

            <div class="venue-gallery">
            @forelse ($venue->images as $image)
                <img src="{{ $image->image_url }}" alt="{{ $venue->name }}" width="240" loading="lazy">
            @empty
                <p>{{ __('No images have been uploaded yet.') }}</p>
            @endforelse
            </div>

          
        </section>

        <dl class="venue-card venue-details">
            <dt>Address</dt>
            <dd>{{ collect([$venue->street_address, $venue->address])->filter()->implode(', ') }}</dd>

            <dt>Map pin</dt>
            <dd>
                @if ($venue->hasCoordinates())
                    {{ number_format($venue->latitude, 5) }}, {{ number_format($venue->longitude, 5) }}
                    &middot; <a href="https://www.google.com/maps/search/?api=1&amp;query={{ $venue->latitude }},{{ $venue->longitude }}" target="_blank" rel="noopener">Open in Google Maps</a>
                @else
                    Not set. Guests see an approximate area. <a href="{{ route('owner.venues.edit', $venue) }}">Add the map pin</a>
                @endif
            </dd>

            <dt>{{ __('Status') }}</dt>
            <dd>{{ ucfirst($venue->status) }}</dd>

            <dt>{{ __('Description') }}</dt>
            <dd>{{ $venue->description ?: 'No description provided.' }}</dd>
        </dl>

        @if ($venue->status === 'pending')
            <p>Your venue is awaiting approval. Customers cannot see it yet.</p>
        @endif




        @if (session('success'))
    <p role="status">{{ session('success') }}</p>
@endif

@error('is_active_by_owner')
    <p role="alert">{{ $message }}</p>
@enderror

@if ($venue->status === 'approved')
    <p>Availability: {{ $venue->is_active_by_owner ? 'Active' : 'Inactive' }}</p>

    <form method="POST" action="{{ route('owner.venues.availability.update', $venue) }}">
        @csrf
        @method('PATCH')

        <input type="hidden" name="is_active_by_owner"
               value="{{ $venue->is_active_by_owner ? '0' : '1' }}">

        <button class="admin-button admin-button--outline" type="submit">
            {{ $venue->is_active_by_owner ? 'Deactivate' : 'Activate' }}
        </button>
    </form>
@endif

@error('archive')
    <p role="alert">{{ $message }}</p>
@enderror


        <h2>Spaces</h2>

        <ul>
            @forelse ($venue->spaces as $space)
                <li>
                    <a href="{{ route('owner.spaces.index', ['space' => $space->id]) }}#space-{{ $space->id }}">{{ $space->name }}</a>
                    <span> · Capacity {{ $space->capacity }}</span>
                </li>
            @empty
                <li>No spaces have been added to this venue.</li>
            @endforelse
        </ul>
    </div>
@endsection
