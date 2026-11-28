@extends('layouts.admin')

@section('title', __('Venue Details'))
@section('hide-layout-heading', '1')

@section('content')
<div class="admin-record admin-venue-record">
        <a class="admin-button admin-button--outline" href="{{ route('admin.venues.index') }}">{{ __('Back to Manage Venues') }}</a>

        <h1>{{ $venue->name }}</h1>
        <p class="admin-description">Check the listing details and decide whether it should be available for bookings.</p>

        <dl>
            <dt>{{ __('Owner') }}</dt>
            <dd>{{ $venue->owner?->name ?? 'Unknown owner' }}</dd>

            <dt>{{ __('Address') }}</dt>
            <dd>{{ $venue->address }}</dd>

            <dt>{{ __('Status') }}</dt>
            <dd>{{ ucfirst($venue->status) }}</dd>

            <dt>{{ __('Description') }}</dt>
            <dd>{{ $venue->description ?: 'No description provided.' }}</dd>
        </dl>



        <section>
    <h2>{{ __('Venue photos') }}</h2>
    <p class="admin-description">Review photos uploaded for this listing and see which one is primary.</p>

    @forelse ($venue->images as $image)
        <figure>
            <img src="{{ $image->image_url }}"
                 alt="Photo of {{ $venue->name }}"
                 width="240"
                 loading="lazy">

            @if ($image->is_primary)
                <figcaption><strong>{{ __('Primary photo') }}</strong></figcaption>
            @endif
        </figure>
    @empty
        <p>No photos have been uploaded for this venue.</p>
    @endforelse
</section>



        @if (session('success'))
    <p role="status">{{ session('success') }}</p>
@endif

@error('review')
    <p role="alert">{{ $message }}</p>
@enderror

@if ($venue->status === 'pending')
    <form method="POST" action="{{ route('admin.venues.approve', $venue) }}"
          data-confirm-title="Approve this venue?" data-confirm="It will become visible to organizers on Convene." data-confirm-button="Approve venue" data-confirm-danger="false">
        @csrf
        @method('PATCH')

        <button class="admin-button admin-button--primary" type="submit">{{ __('Approve') }}</button>
    </form>

    <form method="POST" action="{{ route('admin.venues.reject', $venue) }}"
          data-confirm-title="Reject this venue?" data-confirm="The owner will see that the venue was rejected." data-confirm-button="Reject venue">
        @csrf
        @method('PATCH')

        <button class="admin-button admin-button--danger" type="submit">{{ __('Reject') }}</button>
    </form>
@endif



        <h2>Spaces</h2>
        <p class="admin-description">See the spaces listed at this venue and their guest capacities.</p>


        @error('status')
    <p role="alert">{{ $message }}</p>
@enderror

@if (in_array($venue->status, ['approved', 'inactive'], true))
    <form method="POST" action="{{ route('admin.venues.status', $venue) }}"
          data-confirm-title="Change this venue's status?" data-confirm="This changes whether organizers can find and book it." data-confirm-button="Change status" data-confirm-danger="false">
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
