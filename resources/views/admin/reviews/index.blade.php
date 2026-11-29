@extends('layouts.admin')

@section('title', __('Reviews'))
@section('hide-layout-heading', '1')

@section('content')
    <x-admin.list-heading title="{{ __('Reviews') }}" description="Find organizer feedback and review ratings across venues." />

    @if (session('success'))
        <p role="status">{{ session('success') }}</p>
    @endif

    @if ($errors->any())
        <ul role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('admin.reviews.index') }}" method="GET" class="admin-review-filters">
        <label for="review-search">{{ __('Search reviews') }}</label>
        <input id="review-search" type="search" name="search" value="{{ $search }}"
               placeholder="Booking ID, organizer, venue, or comment" maxlength="100">
        <label for="review-rating">{{ __('Rating') }}</label>
        <select id="review-rating" name="rating">
    <x-admin.table-filters :action="route('admin.reviews.index')">
        <div class="cv-field cv-field--search">
            <label for="admin-reviews-index-search">Search</label>
            <input type="search" placeholder="Organizer, venue, or comment" id="admin-reviews-index-search" name="search" value="{{ $search }}" maxlength="100">
        </div>
        <div class="cv-field">
            <label for="admin-reviews-index-rating">Rating</label>
            <select id="admin-reviews-index-rating" name="rating">
            <option value="">All ratings</option>
            @foreach (range(5, 1) as $value)
                <option value="{{ $value }}" @selected($rating === (string) $value)>{{ $value }}</option>
            @endforeach
        </select>
        <label for="review-sort">{{ __('Sort by') }}</label>
        <select id="review-sort" name="sort">
            @foreach (['newest' => 'Newest first', 'oldest' => 'Oldest first', 'highest' => 'Highest rating', 'lowest' => 'Lowest rating'] as $value => $label)
                <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="admin-button admin-filter-submit">{{ __('Apply filters') }}</button>
        @if ($search !== '' || $rating !== '' || $sort !== 'newest')
            <a class="admin-button admin-button--text" href="{{ route('admin.reviews.index') }}">{{ __('Clear filters') }}</a>
        @endif
    </form>
        </div>
    </x-admin.table-filters>

    <section id="reviews" class="dashboard-panel" aria-labelledby="reviews-title">
        <header class="dashboard-panel-header">
            <h2 id="reviews-title">{{ __('Venue Reviews') }}</h2>
            <p class="dashboard-badge">Overall average: {{ $averageRating === null ? 'No ratings yet' : number_format($averageRating, 1) }}</p>
        </header>
        <div class="dashboard-table-wrap" tabindex="0" role="region" aria-labelledby="reviews-title">
            <table class="dashboard-table admin-reviews-table cv-table-balanced" data-table-kind="admin-reviews-index">
            <colgroup><col style="width: 10%"><col style="width: 19%"><col style="width: 22%"><col style="width: 9%"><col style="width: 10%"><col style="width: 18%"><col style="width: 12%"></colgroup>
                <thead>
                    <tr>
                        <th scope="col">{{ __('Booking') }}</th>
                        <th scope="col">{{ __('Organizer') }}</th>
                        <th scope="col">{{ __('Venue') }}</th>
                        <th scope="col">{{ __('Rating') }}</th>
                        <th scope="col" class="admin-review-comment-column">{{ __('Comment') }}</th>
                        <th scope="col">Reviewed on</th>
                        <th scope="col" class="admin-table-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            <td>{{ $review->booking_id }}</td>
                            <td>{{ $review->booking?->customer?->name ?? '—' }}</td>
                            <td>{{ $review->booking?->venue?->name ?? '—' }}</td>
                            <td><span class="dashboard-badge">{{ $review->rating }}</span></td>
                            <td>
                                @if (filled($review->comment))
                                    <a class="admin-table-icon cv-review-comment-toggle"
                                       href="{{ route('admin.reviews.show', $review) }}#review-comment"
                                       data-review-comment="{{ $review->comment }}"
                                       aria-haspopup="dialog" title="Read comment"
                                       aria-label="Read comment for booking {{ $review->booking_id }}">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/><path d="M8 10h8M8 14h5"/></svg>
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $review->created_at?->format('d M Y') ?? '—' }}</td>
                            <td class="admin-table-actions">
                                <a class="admin-table-icon" href="{{ route('admin.reviews.show', $review) }}" aria-label="View review for booking {{ $review->booking_id }}" title="View">
                                    <x-admin.table-action-icon name="view" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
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
    <dialog id="admin-review-comment-dialog" class="management-dialog" aria-labelledby="admin-review-comment-title">
        <header class="management-dialog-header">
            <h2 id="admin-review-comment-title">Organizer comment</h2>
            <form method="dialog">
                <button type="submit" data-dialog-close aria-label="Close comment" autofocus>×</button>
            </form>
        </header>
        <div class="management-dialog-body">
            <p class="admin-review-comment" data-review-comment-body></p>
        </div>
    </dialog>
@endsection
