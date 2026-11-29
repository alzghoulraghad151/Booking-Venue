@extends('layouts.admin')

@section('title', __('Review details'))
@section('hide-layout-heading', '1')

@section('content')
    <div class="admin-record admin-review-detail cv-detail-page">
        <header class="admin-record-header">
            <div>
                <x-admin.title-row>
                    <h1>{{ __('Review for booking :id', ['id' => $review->booking_id]) }}</h1>
                </x-admin.title-row>
                <p class="admin-description">{{ __('Read the organizer’s feedback and review the linked booking.') }}</p>
            </div>
            <a class="admin-button admin-button--outline" href="{{ route('admin.reviews.index') }}">{{ __('Back to reviews') }}</a>
            @if (Route::has('admin.bookings.show') && $review->booking)
                <a class="admin-button admin-button--secondary" href="{{ route('admin.bookings.show', $review->booking) }}">{{ __('View booking') }}</a>
            @endif
        </header>

        <section class="dashboard-panel" aria-labelledby="review-comment">
            <dl class="cv-detail-facts">
                <div>
                    <dt>{{ __('Organizer') }}</dt>
                    <dd>{{ $review->booking?->customer?->name ?? 'Unavailable' }}</dd>
                </div>
                <div>
                    <dt>{{ __('Venue') }}</dt>
                    <dd>{{ $review->booking?->venue?->name ?? 'Unavailable' }}</dd>
                </div>
                <div>
                    <dt>{{ __('Rating') }}</dt>
                    <dd>{{ $review->rating }} {{ __('out of 5') }}</dd>
                </div>
                <div>
                    <dt>{{ __('Reviewed on') }}</dt>
                    <dd>{{ $review->created_at?->format('d M Y') ?? 'Unavailable' }}</dd>
                </div>
            </dl>
            <h2 id="review-comment">{{ __('Organizer comment') }}</h2>
            <p class="admin-review-comment">{{ filled($review->comment) ? $review->comment : 'No written comment was provided.' }}</p>
        </section>

        <form data-delete-message="This permanently removes the organizer’s rating and comment. The booking will remain." data-delete-action="Delete" data-confirm-title="Delete this review?" action="{{ route('admin.reviews.destroy', $review) }}" method="POST">
                @csrf
                @method('DELETE')
                <button class="admin-button admin-button--danger" type="submit">{{ __('Delete review') }}</button>
            </form>
    </div>
@endsection
