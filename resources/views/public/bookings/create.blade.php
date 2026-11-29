@extends('layouts.users')

@section('title', __('Booking details'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-detail-pages.css') }}?v={{ @filemtime(public_path('css/convene-detail-pages.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/convene-booking-confirm.css') }}?v={{ @filemtime(public_path('css/convene-booking-confirm.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/convene-datepicker.css') }}?v={{ @filemtime(public_path('css/convene-datepicker.css')) }}">
@endpush

@php
    $backUrl = Route::has('spaces.show') ? route('spaces.show', $space) : url()->previous();
    $layoutName = $layout->shortName($space->name);
    $hourlyRate = number_format((float) $space->hourly_rate, 2);
    $includedHours = $package ? \App\Services\BookingPriceCalculator::PACKAGE_INCLUDED_HOURS : 0;
@endphp

{{-- Header and footer come from the shared layout (layouts.users -> partials/site). --}}
@section('content')
<div class="cv-detail bc">
    {{-- ================= Hero ================= --}}
    <header class="bc-hero">
        <div class="cv-wrap bc-hero__inner">
            <div class="bc-hero__text">
                <h1>{{ __('Booking details') }}</h1>
                <p class="bc-hero__lead">{{ __('Choose the date and time, check the price, then send your request to the venue.') }}</p>
            </div>

            {{-- The real flow: options on the space page -> this request -> the owner confirms, then payment
                 opens in My Bookings. This page is always step 2; the app keeps no other step state. --}}
            <ol class="bc-progress" aria-label="{{ __('Booking progress') }}">
                <li class="bc-progress__step is-done">
                    <span class="bc-progress__dot" aria-hidden="true">@include('public.spaces.partials.icon', ['name' => 'check'])</span>
                    <span class="bc-progress__label">{{ __('Choose options') }} <span class="bc-sr">{{ __('(completed)') }}</span></span>
                </li>
                <li class="bc-progress__step is-current" aria-current="step">
                    <span class="bc-progress__dot" aria-hidden="true">2</span>
                    <span class="bc-progress__label">{{ __('Date & time') }}</span>
                </li>
                <li class="bc-progress__step">
                    <span class="bc-progress__dot" aria-hidden="true">3</span>
                    <span class="bc-progress__label">{{ __('Owner approval & payment') }}</span>
                </li>
            </ol>
        </div>
    </header>

    <div class="cv-wrap bc-body">
        @if (session('success'))
            <div class="bc-alert bc-alert--success" role="status">{{ __(session('success')) }}</div>
        @endif

        @if ($errors->any())
            <div class="bc-alert bc-alert--error" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="bc-form"
              class="bc-layout"
              action="{{ route('bookings.store', $space) }}"
              method="POST"
              data-hourly-rate="{{ $space->hourly_rate }}"
              data-package-price="{{ $package?->price ?? 0 }}"
              data-has-package="{{ $package ? 1 : 0 }}"
              data-included-hours="{{ $includedHours }}"
              novalidate>
            @csrf

            {{-- Read-only selection coming from the space details page. --}}
            <input type="hidden" name="event_type_id" value="{{ $eventType->id }}">
            <input type="hidden" name="space_layout_id" value="{{ $layout->id }}">
            @if ($package)
                <input type="hidden" name="package_id" value="{{ $package->id }}">
            @endif

            {{-- ================= Main column: when + price + actions ================= --}}
            <div class="bc-main">
                <section class="cv-card bc-card bc-when" aria-labelledby="bc-when-heading">
                    <header class="bc-card__head">
                        <span class="bc-card__icon" aria-hidden="true">@include('public.spaces.partials.icon', ['name' => 'calendar'])</span>
                        <div class="cv-heading">
                            <h2 id="bc-when-heading">{{ __('Date and time') }}</h2>
                            <p>{{ __('Times are in Amman time (GMT+3). The event must start and end on the same day.') }}</p>
                        </div>
                    </header>

                    <div class="bc-fields">
                        <div class="bc-field bc-field--date">
                            <label for="date">{{ __('Date') }}</label>
                            <input id="date" name="date" type="date" min="{{ $minDate }}" data-datepicker data-today="{{ $minDate }}" value="{{ old('date', $bookingPrefill['date'] ?? '') }}" required @error('date') aria-invalid="true" @enderror>
                            @error('date') <p class="bc-field-error" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div class="bc-field">
                            <label for="start_time">{{ __('Start time') }}</label>
                            <input id="start_time" name="start_time" type="time" step="60" value="{{ old('start_time', $bookingPrefill['start_time'] ?? '') }}" required @error('start_time') aria-invalid="true" @enderror>
                            @error('start_time') <p class="bc-field-error" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div class="bc-field">
                            <label for="end_time">{{ __('End time') }}</label>
                            <input id="end_time" name="end_time" type="time" step="60" value="{{ old('end_time', $bookingPrefill['end_time'] ?? '') }}" required @error('end_time') aria-invalid="true" @enderror>
                            @error('end_time') <p class="bc-field-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </section>

                <section class="cv-card bc-card bc-pricing" aria-labelledby="bc-price-heading">
                    <header class="bc-card__head">
                        <span class="bc-card__icon" aria-hidden="true">@include('public.spaces.partials.icon', ['name' => 'package'])</span>
                        <div class="cv-heading">
                            <h2 id="bc-price-heading">{{ __('Price summary') }}</h2>
                            <p>{{ __($package ? 'Package price plus the space for any time beyond what the package includes.' : 'The space is charged by the hour.') }}</p>
                        </div>
                    </header>

                    {{-- Same rule as BookingPriceCalculator; booking-confirm.js only previews it. --}}
                    <dl class="bc-price">
                        @if ($package)
                            <div class="bc-price__row">
                                <dt>{{ __('Package price') }} <small>{{ $package->name }}</small></dt>
                                <dd>{{ number_format((float) $package->price, 2) }} {{ __('JOD') }}</dd>
                            </div>
                            <div class="bc-price__row">
                                <dt>{{ __('Included duration') }} <small>{{ __('Space time covered by the package') }}</small></dt>
                                <dd>{{ $includedHours }} {{ __(Str::plural('hour', $includedHours)) }}</dd>
                            </div>
                            <div class="bc-price__row">
                                <dt>{{ __('Booked duration') }}</dt>
                                <dd><span id="bc-hours">&mdash;</span> {{ __('h') }}</dd>
                            </div>
                            <div class="bc-price__row">
                                <dt>{{ __('Extra hours') }} <small>{{ $hourlyRate }} {{ __('JOD') }} / {{ __('h') }} &times; <span id="bc-extra-hours">&mdash;</span> {{ __('h') }}</small></dt>
                                <dd><span id="bc-space-price">&mdash;</span> {{ __('JOD') }}</dd>
                            </div>
                        @else
                            <div class="bc-price__row">
                                <dt>{{ __('Hourly rate') }}</dt>
                                <dd>{{ $hourlyRate }} {{ __('JOD') }} / {{ __('h') }}</dd>
                            </div>
                            <div class="bc-price__row">
                                <dt>{{ __('Booked duration') }}</dt>
                                <dd><span id="bc-hours">&mdash;</span> {{ __('h') }}</dd>
                            </div>
                            <div class="bc-price__row">
                                <dt>{{ __('Space cost') }}</dt>
                                <dd><span id="bc-space-price">&mdash;</span> {{ __('JOD') }}</dd>
                            </div>
                        @endif
                    </dl>

                    <div class="bc-total">
                        <span>{{ __('Total') }}</span>
                        <strong><span id="bc-total">&mdash;</span> <small>{{ __('JOD') }}</small></strong>
                    </div>
                    <p id="bc-price-hint" class="bc-hint" aria-live="polite">{{ __('Select a start and end time — the final total appears here.') }}</p>

                    <div class="bc-actions">
                        <button class="cv-btn cv-btn--primary bc-actions__confirm" type="submit">
                            {{ __('Confirm booking') }}
                            @include('public.spaces.partials.icon', ['name' => 'arrow-right'])
                        </button>
                        <a class="cv-btn cv-btn--secondary" href="{{ $backUrl }}">{{ __('Back to space') }}</a>
                    </div>
                    <p class="bc-fine">@include('public.spaces.partials.icon', ['name' => 'info']) {{ __('Nothing is charged now. The venue reviews your request; payment opens in My Bookings once it is confirmed.') }}</p>
                </section>
            </div>

            {{-- ================= Side column: the selection ================= --}}
            <aside class="bc-side" aria-labelledby="bc-selection-heading">
                <section class="cv-card bc-space">
                    <div class="bc-space__photo">
                        @if ($imageUrl)
                            <img src="{{ $imageUrl }}" alt="{{ $space->name }}" referrerpolicy="no-referrer"
                                 onerror="this.hidden=true;this.nextElementSibling.hidden=false;">
                        @endif
                        <div class="bc-space__nophoto" @if ($imageUrl) hidden @endif>{{ __('No photo available') }}</div>
                    </div>

                    <div class="bc-space__body">
                        <p class="cv-eyebrow">{{ __('Your selection') }}</p>
                        <h2 id="bc-selection-heading">{{ $space->name }}</h2>
                        <p class="bc-space__venue">
                            @include('public.spaces.partials.icon', ['name' => 'pin'])
                            {{ $venue->name }} &middot; {{ __($venue->address) }}
                        </p>

                        <dl class="bc-facts">
                            <div>
                                <dt>@include('public.spaces.partials.icon', ['name' => 'event']) {{ __('Event type') }}</dt>
                                <dd>{{ __($eventType->name) }}</dd>
                            </div>
                            <div>
                                <dt>@include('public.spaces.partials.icon', ['name' => 'layout']) {{ __('Layout') }}</dt>
                                <dd>{{ __($layoutName) }}</dd>
                            </div>
                            <div>
                                <dt>@include('public.spaces.partials.icon', ['name' => 'users']) {{ __('Guests') }}</dt>
                                <dd>{{ __('Up to') }} {{ number_format($layout->capacity) }}</dd>
                            </div>
                            <div>
                                <dt>@include('public.spaces.partials.icon', ['name' => 'package']) {{ __('Package') }}</dt>
                                <dd>
                                    @if ($package)
                                        {{ $package->name }}
                                        <small>{{ number_format((float) $package->price, 2) }} {{ __('JOD') }}</small>
                                    @else
                                        {{ __('Space only') }}
                                        <small>{{ $hourlyRate }} {{ __('JOD') }} / {{ __('h') }}</small>
                                    @endif
                                </dd>
                            </div>
                        </dl>

                        <a class="bc-space__link" href="{{ $backUrl }}">
                            {{ __('View space or change options') }}
                            @include('public.spaces.partials.icon', ['name' => 'arrow-right'])
                        </a>
                    </div>
                </section>
            </aside>
        </form>
    </div>

    {{-- Phone: total + confirm stay in reach. Submits the same form. --}}
    <div class="bc-mobilebar">
        <p><small>{{ __('Total') }}</small> <strong><span id="bc-mobile-total">&mdash;</span> {{ __('JOD') }}</strong></p>
        <button class="cv-btn cv-btn--primary" type="submit" form="bc-form">{{ __('Confirm booking') }}</button>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/convene-datepicker.js') }}?v={{ @filemtime(public_path('js/convene-datepicker.js')) }}"></script>
    <script src="{{ asset('js/booking-confirm.js') }}?v={{ @filemtime(public_path('js/booking-confirm.js')) }}"></script>
@endpush
