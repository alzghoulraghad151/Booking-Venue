@extends('layouts.admin')

@section('title', __('Bookings Management'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-bookings.css') }}">
@endpush

@section('content')
    <div class="cv-data-list">

    <div class="bookings-page admin-bookings-page">
        @if (session('success'))
            <div class="alert alert--success" role="status">{{ __(session('success')) }}</div>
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

            <x-admin.table-filters :action="route('admin.bookings.index')">
        <div class="cv-field cv-field--search">
            <label for="admin-bookings-index-organizer">{{ __('Organizer') }}</label>
            <input type="search" placeholder="{{ __('Name or email') }}" id="admin-bookings-index-organizer" name="organizer" value="{{ $filters['organizer'] ?? '' }}">
        </div>
        <div class="cv-field">
            <label for="admin-bookings-index-status">{{ __('Status') }}</label>
            <select id="admin-bookings-index-status" name="status">
                        <option value="">{{ __('All statuses') }}</option>
                        @foreach (['pending', 'confirmed', 'completed', 'cancelled', 'rejected'] as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __(ucfirst($status)) }}</option>
                        @endforeach
                    </select>
        </div>
        <div class="cv-field">
            <label for="admin-bookings-index-venue_id">{{ __('Venue') }}</label>
            <select id="admin-bookings-index-venue_id" name="venue_id">
                        <option value="">{{ __('All venues') }}</option>
                        @foreach ($venues as $venue)
                            <option value="{{ $venue->id }}" @selected((string) ($filters['venue_id'] ?? '') === (string) $venue->id)>
                                {{ $venue->name }}
                            </option>
                        @endforeach
                    </select>
        </div>
        <div class="cv-field">
            <label for="admin-bookings-index-date">{{ __('Event date') }}</label>
            <input id="admin-bookings-index-date" name="date" type="date" value="{{ $filters['date'] ?? '' }}">
        </div>
    </x-admin.table-filters>
        </section>

        <section class="panel">

            <div class="table-scroll dashboard-table-wrap" tabindex="0" role="region" aria-label="{{ __('Bookings table') }}">
                <table class="dashboard-table cv-admin-list-table" data-table-kind="admin-bookings-list">
                    <colgroup><col style="width: 23%"><col style="width: 32%"><col><col><col class="cv-admin-actions-col"></colgroup>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Organizer') }}</th>
                            <th scope="col">{{ __('Venue and event') }}</th>
                            <th scope="col">{{ __('Total') }}</th>
                            <th scope="col">{{ __('Status') }}</th>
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
                                <td data-label="{{ __('Organizer') }}" data-wide>
                                    <span class="cv-identity-name">{{ $booking->customer?->name ?? '—' }}</span>
                                </td>
                                <td data-label="{{ __('Venue and event') }}" data-wide>
                                    <span class="cv-identity-name">{{ $booking->venue?->name ?? '—' }}</span>
                                    <span class="cv-identity-subtitle">{{ $firstDetail?->eventType?->name ?? '—' }}</span>
                                    @if ($firstDetail?->start_at)
                                        <span class="cv-identity-subtitle">{{ $firstDetail->start_at->locale(app()->getLocale())->translatedFormat('d M Y') }}</span>
                                    @endif
                                </td>
                                <td data-label="{{ __('Total') }}" class="amount">{{ number_format((float) $total, 2) }} {{ __('JOD') }}</td>
                                <td data-label="{{ __('Status') }}"><span class="status-badge status-badge--{{ $booking->status }}">{{ __(ucfirst($booking->status)) }}</span></td>
                                <td class="admin-table-actions">
                                    <a class="admin-table-icon" href="{{ route('admin.bookings.show', $booking) }}" aria-label="View details for booking {{ $booking->id }}" title="{{ __('View') }}">
                                        <x-admin.table-action-icon name="view" />
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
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
