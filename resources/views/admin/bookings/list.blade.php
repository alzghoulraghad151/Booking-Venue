@extends('layouts.admin')

@section('title', __('Bookings Management'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-bookings.css') }}">
@endpush

@section('content')
    <div class="cv-data-list">

    <div class="bookings-page admin-bookings-page">
        <p class="page-subtitle">{{ __('Review booking activity across all Convene venues.') }}</p>
        @if (session('success'))
            <div class="alert alert--success" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert--error" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h2>{{ __('Search and filters') }}</h2>
                    <p>Find bookings by organizer, status, venue, or event date.</p>
                </div>
            </div>

            <form id="admin-booking-filters" class="filter-grid" action="{{ route('admin.bookings.index') }}" method="GET">
                <div class="field">
                    <label for="organizer">{{ __('Organizer') }}</label>
                    <input id="organizer" name="organizer" type="search" value="{{ $filters['organizer'] ?? '' }}" placeholder="Name or email">
                </div>
                <div class="field">
                    <label for="status">{{ __('Booking status') }}</label>
                    <select id="status" name="status">
                        <option value="">{{ __('All statuses') }}</option>

            <x-admin.table-filters :action="route('admin.bookings.index')">
        <div class="cv-field cv-field--search">
            <label for="admin-bookings-index-organizer">Organizer</label>
            <input type="search" placeholder="Name or email" id="admin-bookings-index-organizer" name="organizer" value="{{ $filters['organizer'] ?? '' }}">
        </div>
        <div class="cv-field">
            <label for="admin-bookings-index-status">Status</label>
            <select id="admin-bookings-index-status" name="status">
                        <option value="">All statuses</option>
                        @foreach (['pending', 'confirmed', 'completed', 'cancelled', 'rejected'] as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="venue_id">{{ __('Venue') }}</label>
                    <select id="venue_id" name="venue_id">
                        <option value="">{{ __('All venues') }}</option>
        </div>
        <div class="cv-field">
            <label for="admin-bookings-index-venue_id">Venue</label>
            <select id="admin-bookings-index-venue_id" name="venue_id">
                        <option value="">All venues</option>
                        @foreach ($venues as $venue)
                            <option value="{{ $venue->id }}" @selected((string) ($filters['venue_id'] ?? '') === (string) $venue->id)>
                                {{ $venue->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="date">Event date</label>
                    <input id="date" name="date" type="date" value="{{ $filters['date'] ?? '' }}">
                </div>
                <div class="field">
                    <label for="sort">{{ __('Sort by') }}</label>
                    <select id="sort" name="sort">
                        @foreach ([
                            'newest' => 'Newest first',
                            'oldest' => 'Oldest first',
                            'event_date_asc' => 'Event date (earliest)',
                            'event_date_desc' => 'Event date (latest)',
                            'total_desc' => 'Total (highest)',
                            'total_asc' => 'Total (lowest)',
                        ] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-actions">
                    <button class="button admin-filter-submit" type="submit">{{ __('Apply filters') }}</button>
                    <a class="admin-filter-reset" href="{{ route('admin.bookings.index') }}">{{ __('Reset') }}</a>
                </div>
            </form>
        </section>

        <section class="panel">
            <div class="panel-heading panel-heading--row">
                <div>
                    <h2>{{ __('All bookings') }}</h2>
                    <p>Admin access is read-only. Booking decisions are made by venue owners.</p>
                </div>
                <span class="result-count">{{ number_format($bookings->total()) }} results</span>
            </div>
        </div>
        <div class="cv-field">
            <label for="admin-bookings-index-date">Event date</label>
            <input id="admin-bookings-index-date" name="date" type="date" value="{{ $filters['date'] ?? '' }}">
        </div>
    </x-admin.table-filters>
        </section>

        <section class="panel">

            <div class="table-scroll dashboard-table-wrap" tabindex="0" role="region" aria-label="Bookings table">
                <table class="data-table cv-bookings-table cv-table-balanced cv-table-aligned" data-table-kind="admin-bookings-list">
            <colgroup><col style="width: 22%"><col style="width: 25%"><col style="width: 16%"><col style="width: 13%"><col style="width: 14%"><col style="width: 10%"></colgroup>
                    <thead>
                        <tr>
                            <th>{{ __('Booking') }}</th>
                            <th>{{ __('Organizer') }}</th>
                            <th>{{ __('Venue') }}</th>
                            <th>{{ __('Event type') }}</th>
                            <th scope="col">Organizer</th>
                            <th scope="col">Venue / Event</th>
                            <th>Event date</th>
                            <th>Total</th>
                            <th>{{ __('Status') }}</th>
                            <th scope="col" class="admin-table-actions">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($bookings as $booking)
                            @php
                                $firstDetail = $booking->details->sortBy('start_at')->first();
                                $total = $booking->details_sum_total_price ?? $booking->details->sum('total_price');
                            @endphp
                            <tr>
                                <td data-label="Organizer">
                                    <span class="cell-primary">{{ $booking->customer?->name ?? '—' }}</span>
                                </td>
                                <td data-label="Venue"><span class="cell-primary">{{ $booking->venue?->name ?? '—' }}</span><span class="cell-secondary">{{ $firstDetail?->eventType?->name ?? '—' }}</span></td>
                                <td data-label="Event date" class="nowrap">{{ $firstDetail?->start_at?->format('d M Y') ?? '—' }}</td>
                                <td data-label="Total" class="amount">{{ number_format((float) $total, 2) }} JOD</td>
                                <td data-label="Status"><span class="status-badge status-badge--{{ $booking->status }}">{{ ucfirst($booking->status) }}</span></td>
                                <td data-label="Actions" class="admin-table-actions">
                                    <a class="admin-table-icon" href="{{ route('admin.bookings.show', $booking) }}" aria-label="View details for booking {{ $booking->id }}" title="View">
                                        <x-admin.table-action-icon name="view" />
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <strong>{{ __('No bookings found') }}</strong>
                                        <span>{{ __('Try changing or resetting your filters.') }}</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $bookings->links('components.admin.pagination') }}
        </section>
    </div>

    </div>
@endsection