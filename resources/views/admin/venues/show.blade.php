@extends('layouts.admin')

@section('title', __('Venue Details'))
@section('hide-layout-heading', '1')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-venues.css') }}?v={{ filemtime(public_path('css/convene-venues.css')) }}">
@endpush

@section('content')
<div class="admin-record admin-venue-record">
        <a class="admin-button admin-button--outline" href="{{ route('admin.venues.index') }}">{{ __('Back to Manage Venues') }}</a>

        <x-admin.title-row>
            <h1>{{ $venue->name }}</h1>
        </x-admin.title-row>
        <p class="admin-description">{{ __('Check the listing details and decide whether it should be available for bookings.') }}</p>

        <dl>
            <dt>{{ __('Owner') }}</dt>
            <dd>{{ $venue->owner?->name ?? 'Unknown owner' }}</dd>

            <dt>{{ __('Address') }}</dt>
            <dd>{{ $venue->address }}</dd>

            <dt>{{ __('Status') }}</dt>
            <dd>{{ __(ucfirst($venue->status)) }}</dd>

            <dt>{{ __('Description') }}</dt>
            <dd>{{ $venue->description ?: 'No description provided.' }}</dd>
        </dl>



        <section>
            <h2>{{ __('Venue photos') }}</h2>
            <x-venue-photo-gallery :venue="$venue" />
        </section>



        @if (session('success'))
    <p role="status">{{ __(session('success')) }}</p>
@endif

@error('review')
    <p role="alert">{{ $message }}</p>
@enderror

@if ($venue->status === 'pending')
    <form method="POST" action="{{ route('admin.venues.approve', $venue) }}"
          data-confirm-title="Approve this venue?" data-confirm="{{ __('It will become visible to organizers on Convene.') }}" data-confirm-button="Approve venue" data-confirm-danger="false">
        @csrf
        @method('PATCH')

        <button class="admin-button admin-button--primary" type="submit">{{ __('Approve') }}</button>
    </form>

    <form method="POST" action="{{ route('admin.venues.reject', $venue) }}"
          data-confirm-title="Reject this venue?" data-confirm="{{ __('The owner will see that the venue was rejected.') }}" data-confirm-button="Reject venue">
        @csrf
        @method('PATCH')

        <button class="admin-button admin-button--danger" type="submit">{{ __('Reject') }}</button>
    </form>
@endif



        <h2>{{ __('Spaces') }}</h2>
        <p class="admin-description">{{ __('See the spaces listed at this venue and their guest capacities.') }}</p>


        @error('status')
    <p role="alert">{{ $message }}</p>
@enderror

@if (in_array($venue->status, ['approved', 'inactive'], true))
    <form method="POST" action="{{ route('admin.venues.status', $venue) }}"
          data-confirm-title="Change this venue's status?" data-confirm="{{ __('This changes whether organizers can find and book it.') }}" data-confirm-button="Change status" data-confirm-danger="false">
        @csrf
        @method('PATCH')

        <button class="admin-button admin-button--outline" type="submit" name="status"
                value="{{ $venue->status === 'approved' ? 'inactive' : 'approved' }}">
            {{ __($venue->status === 'approved' ? 'Deactivate' : 'Activate') }}
        </button>
    </form>
@endif

        <ul>
            @forelse ($venue->spaces as $space)
                <li>{{ $space->name }} (capacity: {{ $space->capacity }})</li>
            @empty
                <li>{{ __('No spaces have been added to this venue.') }}</li>
            @endforelse
        </ul>
    </div>
@endsection
