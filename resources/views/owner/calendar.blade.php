@extends('layouts.owner')

@section('title', __('Booking Calendar'))
@section('hide-layout-heading', '1')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-owner-calendar.css') }}?v={{ filemtime(public_path('css/convene-owner-calendar.css')) }}">
@endpush

@section('content')
    @php
        $period = match ($mode) {
            'month' => $start->format('F Y'),
            'day' => $start->format('D, j M Y'),
            default => $start->format('j M').' – '.$end->subDay()->format('j M Y'),
        };
        $calendarUrl = fn ($date, $view = null) => route('owner.calendar.index', [
            'view' => $view ?? $mode,
            'date' => $date->toDateString(),
            'space_id' => $spaceId,
        ]);
        $bookingsUrl = route('owner.bookings.index', [
            'date' => $mode === 'day' ? $start->toDateString() : null,
            'space_id' => $spaceId,
        ]);
        $metrics = [
            'confirmed' => ['Confirmed', $bookingCounts->get('confirmed', 0)],
            'pending' => ['Pending', $bookingCounts->get('pending', 0)],
            'completed' => ['Completed', $bookingCounts->get('completed', 0)],
            'closed' => ['Cancelled or rejected', $bookingCounts->get('cancelled', 0) + $bookingCounts->get('rejected', 0)],
        ];
        $rows = collect($days)->flatMap(fn ($day) => $day['events']);
    @endphp

    <div class="owner-calendar">
        <x-admin.list-heading title="Booking Calendar" description="See reservations across your spaces. All times are in Jordan time." />

        @if ($errors->any())
            <ul role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <div class="owner-calendar-overview">
            <section class="owner-calendar-panel" aria-labelledby="calendar-title">
                <header class="owner-calendar-heading">
                    <div>
                        <h2 id="calendar-title">Space Schedule</h2>
                        <p>{{ $period }}</p>
                    </div>
                    <nav class="owner-calendar-period-nav" aria-label="Calendar dates">
                        <a class="owner-calendar-icon" href="{{ $calendarUrl($previous) }}" aria-label="Previous {{ $mode }}" title="Previous {{ $mode }}">‹</a>
                        <a href="{{ $calendarUrl($today) }}">Today</a>
                        <a class="owner-calendar-icon" href="{{ $calendarUrl($end) }}" aria-label="Next {{ $mode }}" title="Next {{ $mode }}">›</a>
                    </nav>
                </header>

                <form class="owner-calendar-filters" action="{{ route('owner.calendar.index') }}" method="GET">
                    <label>Date <input type="date" name="date" value="{{ $anchor->toDateString() }}"></label>
                    <label>View
                        <select name="view">
                            @foreach (['day', 'week', 'month'] as $view)
                                <option value="{{ $view }}" @selected($mode === $view)>{{ ucfirst($view) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Space
                        <select name="space_id">
                            <option value="">All my spaces</option>
                            @foreach ($spaces as $space)
                                <option value="{{ $space->id }}" @selected($spaceId === $space->id)>
                                    {{ $space->name }} · {{ $space->venue->name }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <button class="admin-filter-submit" type="submit">Apply</button>
                </form>

                @if ($spaces->isEmpty())
                    <p class="owner-calendar-empty">No spaces yet. Add a venue and a space to see bookings on your calendar.</p>
                @else
                    <div class="owner-calendar-grid {{ $mode === 'day' ? 'owner-calendar-grid--day' : '' }}" aria-label="Dates in {{ $period }}">
                        @if ($mode !== 'day')
                            @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                                <span class="owner-calendar-weekday" aria-hidden="true">{{ $weekday }}</span>
                            @endforeach
                            @for ($offset = 1; $offset < $start->dayOfWeekIso; $offset++)
                                <span aria-hidden="true"></span>
                            @endfor
                        @endif

                        @foreach ($days as $day)
                            @php
                                $date = $day['date'];
                                $dayBookings = collect($day['events'])->pluck('detail.booking')->unique('id');
                                $count = $dayBookings->count();
                                $tones = $dayBookings->map(fn ($booking) => in_array($booking->status, ['cancelled', 'rejected'], true) ? 'closed' : $booking->status)->unique();
                                $tone = $tones->count() > 1 ? 'mixed' : ($tones->first() ?? 'empty');
                                $description = $date->format('l, j F Y').', '.$count.' '.Str::plural('booking', $count).($tone === 'mixed' ? ', mixed statuses' : ($count ? ', '.strtolower($metrics[$tone][0]) : ''));
                            @endphp
                            <a class="owner-calendar-tile owner-calendar-tone--{{ $tone }}"
                               href="{{ $calendarUrl($date, 'day') }}"
                               aria-label="{{ $description }}" title="{{ $description }}"
                               @if ($date->isSameDay($today)) aria-current="date" @endif>
                                <time datetime="{{ $date->toDateString() }}">{{ $mode === 'day' ? $date->format('D, j M') : $date->format('d') }}</time>
                                <span aria-hidden="true">{{ $count ?: '—' }}</span>
                            </a>
                        @endforeach
                    </div>

                    <ul class="owner-calendar-legend" aria-label="Booking statuses">
                        @foreach ($metrics + ['mixed' => ['Mixed'], 'empty' => ['No bookings']] as $tone => [$label])
                            <li class="owner-calendar-tone--{{ $tone }}">{{ $label }}</li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="owner-calendar-panel" aria-labelledby="calendar-summary">
                <header class="owner-calendar-heading">
                    <div>
                        <h2 id="calendar-summary">Booking Summary</h2>
                        <p>{{ $period }}</p>
                    </div>
                </header>
                <dl class="owner-calendar-metrics">
                    @foreach ($metrics as $tone => [$label, $value])
                        <div class="owner-calendar-metric owner-calendar-tone--{{ $tone }}">
                            <dt>{{ $label }}</dt>
                            <dd>{{ number_format($value) }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        </div>

        <section class="owner-calendar-panel" aria-labelledby="calendar-booking-list">
            <header class="owner-calendar-heading">
                <div>
                    <h2 id="calendar-booking-list">Booking List</h2>
                    <p>{{ $period }}</p>
                </div>
                <a class="owner-calendar-list-link" href="{{ $bookingsUrl }}">View all {{ $mode === 'day' && $bookingCounts->sum() > 0 ? $bookingCounts->sum().' ' : '' }}bookings</a>
            </header>
            <div class="dashboard-table-wrap owner-calendar-table" role="region" aria-label="Reservations in the selected period">
                <table class="dashboard-table">
                    <colgroup><col style="width: 25%"><col style="width: 32%"><col style="width: 25%"><col></colgroup>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Organizer') }}</th>
                            <th scope="col">Space</th>
                            <th scope="col">{{ __('Date and time') }}</th>
                            <th scope="col">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $event)
                            @php
                                $detail = $event['detail'];
                                $booking = $detail->booking;
                                $rowTone = in_array($booking->status, ['cancelled', 'rejected'], true) ? 'closed' : $booking->status;
                            @endphp
                            <tr>
                                <td data-label="{{ __('Organizer') }}">
                                    <a class="cv-identity-name" href="{{ route('owner.bookings.show', $booking) }}">{{ $booking->customer?->name ?? 'Organizer unavailable' }}</a>
                                    <span class="cv-identity-subtitle">Booking #{{ $booking->id }}</span>
                                </td>
                                <td data-label="Space">
                                    <span class="cv-identity-name">{{ $detail->space->name }}</span>
                                    <span class="cv-identity-subtitle">{{ $detail->space->venue?->name }}</span>
                                </td>
                                <td data-label="{{ __('Date and time') }}">
                                    <time class="cv-identity-name" datetime="{{ $event['start']->toIso8601String() }}">{{ $event['start']->format('D, j M') }}</time>
                                    <span class="cv-identity-subtitle">{{ $event['start']->format('H:i') }}–{{ $event['end']->isStartOfDay() ? '24:00' : $event['end']->format('H:i') }}</span>
                                    @if ($event['overlap'])
                                        <span class="owner-calendar-overlap">Time overlap</span>
                                    @endif
                                </td>
                                <td data-label="{{ __('Status') }}">
                                    <span class="owner-calendar-pill owner-calendar-tone--{{ $rowTone }}">{{ ucfirst($booking->status) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4">No bookings in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
