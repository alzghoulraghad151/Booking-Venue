@extends('layouts.admin')

@section('title', __('Reviews'))
@section('hide-layout-heading', '1')

@section('content')
    <x-admin.list-heading title="{{ __('Reviews') }}" description="{{ __('Find organizer feedback and review ratings across venues.') }}" />
    <div class="cv-data-list">


    @if (session('success'))
        <p role="status">{{ __(session('success')) }}</p>
    @endif

    @if ($errors->any())
        <ul role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <x-admin.table-filters :action="route('admin.reviews.index')">
        <div class="cv-field cv-field--search">
            <label for="admin-reviews-index-search">{{ __('Search') }}</label>
            <input type="search" placeholder="{{ __('Organizer, venue, or comment') }}" id="admin-reviews-index-search" name="search" value="{{ $search }}" maxlength="100">
        </div>
        <div class="cv-field">
            <label for="admin-reviews-index-rating">{{ __('Rating') }}</label>
            <select id="admin-reviews-index-rating" name="rating">
            <option value="">{{ __('All ratings') }}</option>
            @foreach (range(5, 1) as $value)
                <option value="{{ $value }}" @selected($rating === (string) $value)>{{ $value }}</option>
            @endforeach
        </select>
        </div>
        <div class="cv-field">
            <label for="review-sort">{{ __('Sort by') }}</label>
        <select id="review-sort" name="sort">
            <option value="" @selected($sort === 'newest')>{{ __('Newest first') }}</option>
            @foreach (['oldest' => 'Oldest first', 'highest' => 'Highest rating', 'lowest' => 'Lowest rating'] as $value => $label)
                <option value="{{ $value }}" @selected($sort === $value)>{{ __($label) }}</option>
            @endforeach
        </select>
        </div>
    </x-admin.table-filters>

    <section id="reviews" class="dashboard-panel" aria-labelledby="reviews-title">
        <header class="dashboard-panel-header">
            <h2 id="reviews-title">{{ __('Venue Reviews') }}</h2>
            <p class="dashboard-badge">{{ __('Overall average: :rating', ['rating' => $averageRating === null ? __('No ratings yet') : number_format($averageRating, 1)]) }}</p>
        </header>
        <div class="dashboard-table-wrap" tabindex="0" role="region" aria-labelledby="reviews-title">
            <table class="dashboard-table admin-reviews-table cv-admin-list-table" data-table-kind="admin-reviews-index">
                <colgroup><col style="width: 29%"><col style="width: 25%"><col style="width: 10%"><col><col class="cv-admin-actions-col cv-admin-actions-col--two"></colgroup>
                <thead>
                    <tr>
                        <th scope="col">{{ __('Organizer') }}</th>
                        <th scope="col">{{ __('Venue') }}</th>
                        <th scope="col">{{ __('Rating') }}</th>
                        <th scope="col">{{ __('Reviewed on') }}</th>
                        <th scope="col" class="admin-table-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            <td data-label="{{ __('Organizer') }}" data-wide>
                                <span class="cv-identity-name">{{ $review->booking?->customer?->name ?? '—' }}</span>
                                <span class="cv-identity-subtitle">{{ __('Booking') }} {{ $review->booking_id }}</span>
                            </td>
                            <td data-label="{{ __('Venue') }}">{{ $review->booking?->venue?->name ?? '—' }}</td>
                            <td data-label="{{ __('Rating') }}"><span class="dashboard-badge">{{ $review->rating }}</span></td>
                            <td data-label="{{ __('Reviewed on') }}">{{ $review->created_at?->format('d M Y') ?? '—' }}</td>
                            <td class="admin-table-actions">
                                <div class="admin-table-action-group">
                                    @if (filled($review->comment))
                                        <a class="admin-table-icon cv-review-comment-toggle"
                                           href="{{ route('admin.reviews.show', $review) }}#review-comment"
                                           data-review-comment="{{ $review->comment }}"
                                           aria-haspopup="dialog" title="{{ __('Read comment') }}"
                                           aria-label="Read comment for booking {{ $review->booking_id }}">
                                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/><path d="M8 10h8M8 14h5"/></svg>
                                        </a>
                                    @endif
                                    <a class="admin-table-icon" href="{{ route('admin.reviews.show', $review) }}" aria-label="View review for booking {{ $review->booking_id }}" title="{{ __('View') }}">
                                        <x-admin.table-action-icon name="view" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                {{ $search !== '' || $rating !== '' ? 'No reviews match your filters.' : 'No reviews have been submitted yet.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $reviews->onEachSide(1)->links('components.admin.pagination') }}
    </section>


    </div>
    <dialog id="admin-review-comment-dialog" class="management-dialog management-dialog--preview" aria-labelledby="admin-review-comment-title">
        <header class="management-dialog-header">
            <h2 id="admin-review-comment-title">{{ __('Organizer comment') }}</h2>
            <form method="dialog">
                <button type="submit" data-dialog-close aria-label="{{ __('Close comment') }}" autofocus>×</button>
            </form>
        </header>
        <div class="management-dialog-body">
            <p class="admin-review-comment" data-review-comment-body></p>
        </div>
    </dialog>
@endsection
