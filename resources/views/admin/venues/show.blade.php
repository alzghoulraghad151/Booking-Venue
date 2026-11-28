@extends('layouts.admin')

@section('title', 'Venue Details')
@section('hide-layout-heading', '1')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-venues.css') }}?v={{ filemtime(public_path('css/convene-venues.css')) }}">
@endpush

@section('content')
<div class="admin-record admin-venue-record">
        <a class="admin-button admin-button--outline" href="{{ route('admin.venues.index') }}">Back to Manage Venues</a>

        <h1>{{ $venue->name }}</h1>
        <p class="admin-description">Check the listing details and decide whether it should be available for bookings.</p>

        <dl>
            <dt>Owner</dt>
            <dd>{{ $venue->owner?->name ?? 'Unknown owner' }}</dd>

            <dt>Address</dt>
            <dd>{{ $venue->address }}</dd>

            <dt>Status</dt>
            <dd>{{ ucfirst($venue->status) }}</dd>

            <dt>Description</dt>
            <dd>{{ $venue->description ?: 'No description provided.' }}</dd>
        </dl>



        <section>
            <h2>Venue photos</h2>
            <x-venue-photo-gallery :venue="$venue" />
        </section>



        @if (session('success'))
    <p role="status">{{ session('success') }}</p>
@endif

@error('review')
    <p role="alert">{{ $message }}</p>
@enderror

@if ($venue->status === 'pending')
    <form method="POST" action="{{ route('admin.venues.approve', $venue) }}"
          data-delete-message="Approve this venue and make it eligible for bookings?" data-delete-action="Approve venue" data-delete-tone="primary"
          onsubmit="return confirm('Approve this venue?')">
        @csrf
        @method('PATCH')

        <button class="admin-button admin-button--primary" type="submit">Approve</button>
    </form>

    <form method="POST" action="{{ route('admin.venues.reject', $venue) }}"
          data-delete-message="Reject this venue listing?" data-delete-action="Reject venue"
          onsubmit="return confirm('Reject this venue?')">
        @csrf
        @method('PATCH')

        <button class="admin-button admin-button--danger" type="submit">Reject</button>
    </form>
@endif



        <h2>Spaces</h2>
        <p class="admin-description">See the spaces listed at this venue and their guest capacities.</p>


        @error('status')
    <p role="alert">{{ $message }}</p>
@enderror

@if (in_array($venue->status, ['approved', 'inactive'], true))
    <form method="POST" action="{{ route('admin.venues.status', $venue) }}"
          data-delete-message="{{ $venue->status === 'approved' ? 'Deactivate this venue listing?' : 'Activate this venue listing?' }}"
          data-delete-action="{{ $venue->status === 'approved' ? 'Deactivate venue' : 'Activate venue' }}"
          @if ($venue->status === 'inactive') data-delete-tone="primary" @endif
          onsubmit="return confirm('Change the status of this venue?')">
        @csrf
        @method('PATCH')

        <button class="admin-button admin-button--outline" type="submit" name="status"
                value="{{ $venue->status === 'approved' ? 'inactive' : 'approved' }}">
            {{ $venue->status === 'approved' ? 'Deactivate' : 'Activate' }}
        </button>
    </form>
@endif

        <ul>
            @forelse ($venue->spaces as $space)
                <li>{{ $space->name }} (capacity: {{ $space->capacity }})</li>
            @empty
                <li>No spaces have been added to this venue.</li>
            @endforelse
        </ul>
    </div>
@endsection
