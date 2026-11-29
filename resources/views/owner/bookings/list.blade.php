@extends('layouts.owner')

@section('title', __('Bookings'))
@section('subtitle', __('Review requests for your venues and make booking decisions.'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-bookings.css') }}">
@endpush

@section('content')
    <div class="cv-data-list">

    <div class="bookings-page admin-bookings-page">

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
            <x-admin.table-filters :action="route('owner.bookings.index')">
        <div class="cv-field cv-field--search">
            <label for="owner-bookings-index-organizer">Organizer</label>
            <input type="search" placeholder="Name or email" id="owner-bookings-index-organizer" name="organizer" value="{{ $filters['organizer'] ?? '' }}">
        </div>
        <div class="cv-field">
            <label for="owner-bookings-index-status">Status</label>
            <select id="owner-bookings-index-status" name="status">
                        <option value="">All statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
        </div>
        <div class="cv-field">
            <label for="owner-bookings-index-space_id">Space</label>
            <select id="owner-bookings-index-space_id" name="space_id">
                        <option value="">All spaces</option>
                        @foreach ($spaces as $space)
                            <option value="{{ $space->id }}" @selected((string) ($filters['space_id'] ?? '') === (string) $space->id)>
                                {{ $space->name }}@if ($space->venue) — {{ $space->venue->name }}@endif
                            </option>
                        @endforeach
                    </select>
        </div>
        <div class="cv-field">
            <label for="owner-bookings-index-date">Event date</label>
            <input id="owner-bookings-index-date" name="date" type="date" value="{{ $filters['date'] ?? '' }}">
        </div>
    </x-admin.table-filters>
        </section>

        <section class="panel">

            <div class="table-scroll dashboard-table-wrap" tabindex="0" role="region" aria-label="Booking records">
                <table class="data-table cv-bookings-table cv-table-balanced cv-table-aligned" data-table-kind="owner-bookings-list">
            <colgroup><col style="width: 22%"><col style="width: 25%"><col style="width: 16%"><col style="width: 13%"><col style="width: 14%"><col style="width: 10%"></colgroup>
                    <thead>
                        <tr>
                            <th scope="col">Organizer</th>
                            <th scope="col">Venue / Spaces</th>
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
                                $eventStart = $firstDetail?->start_at?->copy()->timezone(\App\Http\Requests\PublicBookingDetailsRequest::TIMEZONE);
                            @endphp
                            <tr>
                                <td data-label="Organizer">
                                    <span class="cell-primary">{{ $booking->customer?->name ?? '—' }}</span>
                                </td>
                                <td data-label="Venue"><span class="cell-primary">{{ $booking->venue?->name ?? '—' }}</span><span class="cell-secondary">{{ number_format($booking->details_count) }} space(s)</span></td>
                                <td data-label="Event date" class="nowrap">{{ $eventStart?->format('d M Y') ?? '—' }}</td>
                                <td data-label="Total" class="amount">{{ number_format((float) $booking->details_sum_total_price, 2) }} JOD</td>
                                <td data-label="Status"><span class="status-badge status-badge--{{ $booking->status }}">{{ ucfirst($booking->status) }}</span></td>
                                <td data-label="Actions" class="admin-table-actions">
                                    <a class="admin-table-icon" href="{{ route('owner.bookings.show', $booking) }}" aria-label="View details for booking {{ $booking->id }}" title="View">
                                        <x-admin.table-action-icon name="view" />
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <span class="empty-mark" aria-hidden="true">E</span>
                                        <strong>{{ __('No bookings found') }}</strong>
                                        <span>No bookings were found for your venues. Try changing your filters.</span>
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