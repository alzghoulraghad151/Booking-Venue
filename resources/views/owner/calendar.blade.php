@extends('layouts.owner')

@section('title', __('Booking Calendar'))
@section('subtitle', 'Check scheduled bookings across your spaces.')

@section('content')
    <section class="dashboard-panel" aria-labelledby="calendar-filters">
        <h2 id="calendar-filters">Calendar filters</h2>

        @if ($errors->any())
            <ul class="calendar-errors" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form class="calendar-controls" action="{{ route('owner.calendar.index') }}" method="GET">
            <label>Date <input type="date" name="date" value="{{ $anchor->toDateString() }}"></label>
            <label>View
                <select name="view">
                    <option value="day" @selected($mode === 'day')>{{ __('Day') }}</option>
                    <option value="week" @selected($mode === 'week')>{{ __('Week') }}</option>
                    <option value="month" @selected($mode === 'month')>{{ __('Month') }}</option>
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
            <button class="admin-filter-submit" type="submit">{{ __('Apply filters') }}</button>
        </form>
    </section>

    <section class="dashboard-panel" aria-labelledby="calendar-title">
        <header class="dashboard-panel-header">
            <div>
                <h2 id="calendar-title">
                    @if ($mode === 'month')
                        {{ $start->format('F Y') }}
                    @elseif ($mode === 'day')
                        {{ $start->format('D, j M Y') }}
                    @else
                        {{ $start->format('j M Y') }} – {{ $end->subDay()->format('j M Y') }}
                    @endif
                </h2>
                <p class="dashboard-note">{{ __('All times in Asia/Amman.') }}</p>
            </div>
            <nav class="calendar-navigation" aria-label="Calendar dates">
                <a href="{{ route('owner.calendar.index', ['view' => $mode, 'date' => $previous->toDateString(), 'space_id' => $spaceId]) }}">{{ __('Previous') }}</a>
                <a href="{{ route('owner.calendar.index', ['view' => $mode, 'date' => $today->toDateString(), 'space_id' => $spaceId]) }}">{{ __('Today') }}</a>
                <a href="{{ route('owner.calendar.index', ['view' => $mode, 'date' => $end->toDateString(), 'space_id' => $spaceId]) }}">{{ __('Next') }}</a>
            </nav>
        </header>

               <ul class="calendar-legend" aria-label="Booking statuses">
            @foreach (['pending', 'confirmed', 'completed', 'rejected'] as $status)
                <li class="calendar-status calendar-status--{{ $status }}">{{ ucfirst($status) }}</li>
            @endforeach
        </ul>
        <p class="dashboard-note">Confirmed and completed bookings occupy time. Pending requests can overlap. Rejected bookings release their time.</p>

        @if ($spaces->isEmpty())
            <p>No spaces yet. Add a venue and a space to see bookings on your calendar.</p>
        @else
            <div class="calendar-days calendar-days--{{ $mode }}">
                @if ($mode === 'month')
                    @for ($offset = 1; $offset < $start->dayOfWeekIso; $offset++)
                        <div class="calendar-day-spacer" aria-hidden="true"></div>
                    @endfor
                @endif

                @foreach ($days as $day)
                    @php
                        $bookingCount = collect($day['events'])->pluck('detail.booking_id')->unique()->count();
                        $bookingsUrl = $bookingCount > 1
                            ? route('owner.bookings.index', array_filter([
                                'date' => $day['date']->toDateString(),
                                'space_id' => $spaceId,
                            ]))
                            : null;
                    @endphp
                    <section class="calendar-day" aria-labelledby="calendar-day-{{ $loop->index }}">
                        <h3 id="calendar-day-{{ $loop->index }}">
                            @if ($bookingsUrl)
                                <a href="{{ $bookingsUrl }}">{{ $day['date']->format('D, j M') }}</a>
                            @else
                                {{ $day['date']->format('D, j M') }}
                            @endif
                        </h3>
                        @forelse ($bookingsUrl ? array_slice($day['events'], 0, 2) : $day['events'] as $event)
                            @include('owner.partials.calendar-event', ['event' => $event])
                        @empty
                            <p class="dashboard-note">{{ __('No bookings.') }}</p>
                        @endforelse
                        @if ($bookingsUrl)
                            <p><a href="{{ $bookingsUrl }}">View all {{ $bookingCount }} bookings</a></p>
                        @endif
                    </section>
                @endforeach
            </div>
        @endif
    </section>
@endsection
