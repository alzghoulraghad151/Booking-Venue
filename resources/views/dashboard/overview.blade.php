@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-admin-dashboard.css') }}?v={{ filemtime(public_path('css/convene-admin-dashboard.css')) }}">
    <script src="{{ asset('js/convene-admin-dashboard.js') }}?v={{ filemtime(public_path('js/convene-admin-dashboard.js')) }}" defer></script>
@endpush

@php
    $mappedVenues = array_sum(array_column($jordanMap['regions'], 'total'));
    $mappedPending = array_sum(array_column($jordanMap['regions'], 'pending'));
    $range = $financialRanges['7-days'];
    $totals = $range['overall'];
    $formatAmount = fn (int $amount): string => number_format(ceil($amount / 100));
    $financialLabel = $isOwner ? 'Profit' : 'Commission';
    $financialNoun = strtolower($financialLabel);
    $routePrefix = $isOwner ? 'owner.' : 'admin.';
@endphp

<div class="convene-dashboard" data-dashboard data-financial-label="{{ __($financialLabel) }}">
    <script type="application/json" data-financial-data>@json($financialRanges)</script>
    <section class="convene-dashboard-card convene-dashboard-insights" aria-labelledby="dashboard-insights-title">
        <header class="convene-dashboard-header">
            <div>
                <h2 id="dashboard-insights-title">{{ __('Dashboard Insights') }}</h2>
                <p>{{ __($isOwner ? 'Profit after platform commission' : 'Commission by booking start') }} · <span data-revenue-scope>{{ __('All governorates') }}</span> · <span data-current-dates>{{ $range['currentDates'] }}</span> {{ __('· Jordan time') }}</p>
            </div>
            <div class="convene-revenue-filter">
                <label for="revenue-date-range">{{ __('Date range') }}</label>
                <select id="revenue-date-range" data-revenue-range>
                    @foreach ($financialRanges as $key => $option)
                        <option value="{{ $key }}">{{ $option['label'] }}</option>
                    @endforeach
                </select>
            </div>
        </header>
        <dl class="convene-dashboard-stats">
            <div>
                <dt>{{ __($financialLabel) }}</dt>
                <dd class="convene-dashboard-money"><span data-financial-current>{{ $formatAmount($totals['currentTotal']) }}</span> <small>{{ __('JOD') }}</small></dd>
                <dd data-current-period>{{ $range['label'] }}</dd>
            </div>
            <div>
                <dt>{{ __('Previous') }} {{ __($financialLabel) }}</dt>
                <dd class="convene-dashboard-money"><span data-financial-previous>{{ $formatAmount($totals['previousTotal']) }}</span> <small>{{ __('JOD') }}</small></dd>
                <dd data-previous-dates>{{ $range['previousDates'] }}</dd>
            </div>
            @if ($isOwner)
                <div><dt>{{ __('Total Spaces') }}</dt><dd>{{ number_format($totalSpaces) }}</dd><dd>{{ number_format($activeSpaces) }} active</dd></div>
            @else
                <div><dt>{{ __('Total Users') }}</dt><dd>{{ number_format($totalUsers) }}</dd><dd>{{ number_format($totalOwners) }} venue owners</dd></div>
            @endif
            <div><dt>{{ __('Total Venues') }}</dt><dd>{{ number_format($totalVenues) }}</dd><dd>{{ number_format($pendingVenues) }} awaiting review</dd></div>
            <div><dt>{{ __('Total Bookings') }}</dt><dd>{{ number_format($totalBookings) }}</dd><dd>{{ number_format($pendingBookings) }} pending</dd></div>
        </dl>
    </section>

    <section class="convene-dashboard-card convene-dashboard-activity" aria-labelledby="dashboard-chart-title">
        <header class="convene-dashboard-header">
            <h2 id="dashboard-chart-title" data-revenue-chart-title>{{ __('Daily :label', ['label' => __($financialLabel)]) }}</h2>
            <p data-revenue-scope>{{ __('All governorates') }}</p>
        </header>

        <div class="convene-revenue-legend">
            <span data-current-dates>{{ $range['currentDates'] }}</span>
            <span data-previous-dates>{{ $range['previousDates'] }}</span>
        </div>
        <p class="convene-revenue-note"><span data-revenue-grouping hidden>{{ __('Bars group up to five days.') }} </span>{{ __($isOwner ? 'Confirmed and completed bookings by start date in Jordan time.' : 'Based on booking start, Jordan time.') }} {{ __('Includes today so far.') }}</p>
        <div class="convene-revenue-plot">
            <ul class="convene-revenue-axis" aria-label="{{ __($financialLabel) }} axis in JOD">
                @foreach ($totals['axisTicks'] as $tick)
                    <li data-revenue-axis-tick>{{ $formatAmount($tick) }} {{ __('JOD') }}</li>
                @endforeach
            </ul>
            <ul class="convene-activity-chart" data-revenue-chart aria-label="Daily {{ $financialNoun }} in JOD, Jordan time">
                @foreach ($totals['current'] as $index => $day)
                    @php($previousDay = $totals['previous'][$index])
                    <li tabindex="0" data-revenue-day aria-label="{{ $day['date'] }}, {{ $formatAmount($day['amount']) }} JOD. {{ $previousDay['date'] }}, {{ $formatAmount($previousDay['amount']) }} JOD.">
                        <div class="convene-activity-track" aria-hidden="true">
                            <div data-revenue-bar="previous" class="convene-activity-bar convene-activity-bar--previous" style="--bar-height: {{ max(0, $previousDay['amount'] / $totals['axisTicks'][0] * 100) }}%"></div>
                            <div data-revenue-bar="current" class="convene-activity-bar" style="--bar-height: {{ max(0, $day['amount'] / $totals['axisTicks'][0] * 100) }}%"></div>
                            <div class="convene-revenue-tooltip">
                                <span data-revenue-tooltip="current">{{ $day['date'] }} · {{ $formatAmount($day['amount']) }} {{ __('JOD') }}</span>
                                <span data-revenue-tooltip="previous">{{ $previousDay['date'] }} · {{ $formatAmount($previousDay['amount']) }} {{ __('JOD') }}</span>
                            </div>
                        </div>
                        <span data-revenue-day-label aria-hidden="true">{{ $day['label'] }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="convene-dashboard-card convene-dashboard-geography" aria-labelledby="geography-title" data-venue-map>
        <header class="convene-dashboard-header">
            <div>
                <h2 id="geography-title">{{ __(':label by Governorate', ['label' => __($financialLabel)]) }}</h2>
                <p>{{ $mappedVenues === 1 && app()->isLocale('en') ? 'Jordan · 1 mapped venue' : __('Jordan · :count mapped venues', ['count' => number_format($mappedVenues)]) }}</p>
            </div>
        </header>

        <figure class="convene-map-figure">
            <svg viewBox="{{ $jordanMap['viewBox'] }}" class="convene-jordan-map" role="group" aria-label="{{ __('Interactive map of Jordan’s 12 governorates') }}">
                @foreach ($jordanMap['regions'] as $code => $region)
                    <path d="{{ $region['path'] }}" data-region="{{ $code }}" data-name="{{ __($region['name']) }}"
                        data-total="{{ $region['total'] }}" data-pending="{{ $region['pending'] }}"
                        data-has-amount="{{ $range['regions'][$code]['currentTotal'] !== 0 ? 'true' : 'false' }}"
                        role="button" tabindex="0" aria-pressed="false"
                        aria-label="{{ __($region['name']) }}, {{ $region['total'] }} {{ Str::plural('venue', $region['total']) }}, {{ $region['pending'] }} awaiting review, {{ $formatAmount($range['regions'][$code]['currentTotal']) }} JOD {{ $financialNoun }} · {{ $range['label'] }}">
                    </path>
                @endforeach
            </svg>
            <div class="convene-map-tooltip" data-map-tooltip aria-hidden="true" hidden>
                <strong data-tooltip-name></strong>
                <span data-tooltip-count></span>
                <span data-tooltip-amount></span>
            </div>
        </figure>

        <div class="convene-map-select">
            <label for="revenue-governorate">{{ __('Governorate') }}</label>
            <select id="revenue-governorate" data-map-select>
                <option value="">{{ __('All governorates') }}</option>
                @foreach ($jordanMap['regions'] as $code => $region)
                    <option value="{{ $code }}">{{ __($region['name']) }}</option>
                @endforeach
            </select>
        </div>

        <div class="convene-map-summary" data-map-summary aria-live="polite" aria-atomic="true"
            data-total="{{ $mappedVenues }}" data-pending="{{ $mappedPending }}">
            <strong data-map-name>{{ __('All governorates') }}</strong>
            <span data-map-count>{{ number_format($mappedVenues) }} {{ Str::plural('venue', $mappedVenues) }} · {{ number_format($mappedPending) }} awaiting review</span>
            <div class="convene-map-revenue">
                <span>{{ __($financialLabel) }} · <span data-current-period>{{ $range['label'] }}</span></span>
                <strong class="convene-dashboard-money" data-map-financial>{{ $formatAmount($totals['currentTotal']) }} {{ __('JOD') }}</strong>
            </div>
        </div>
        <footer class="convene-map-credit">
            @if ($jordanMap['unassigned'])
                <span>{{ number_format($jordanMap['unassigned']) }} {{ Str::plural('venue', $jordanMap['unassigned']) }} with no matching governorate</span>
            @endif
            <span data-unassigned-financial @if ($range['unassignedTotal'] === 0) hidden @endif><span class="convene-dashboard-money" data-unassigned-amount>{{ $formatAmount($range['unassignedTotal']) }} {{ __('JOD') }}</span> in {{ $financialNoun }} without a matching governorate</span>
            <span>{{ __('Map adapted from') }} <a href="https://amcharts.com/svg-maps/jordan/">amCharts</a> · <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a></span>
        </footer>
    </section>

    <section class="convene-dashboard-card convene-dashboard-bookings" aria-labelledby="recent-bookings-title">
        <header class="convene-dashboard-header">
            <h2 id="recent-bookings-title">{{ __('Recent Bookings') }}</h2>
            <div class="convene-bookings-actions">
                <a href="{{ route($routePrefix.'bookings.index') }}">{{ __('View all bookings') }}</a>
                <button type="button" class="convene-bookings-reset" data-booking-sort-reset hidden>{{ __('Reset sorting') }}</button>
            </div>
        </header>
        <div class="convene-dashboard-table{{ $isOwner ? ' dashboard-table-wrap cv-owner-dashboard-table' : '' }}" tabindex="0" role="region" aria-labelledby="recent-bookings-title">
            <table data-recent-bookings-table data-first-column="{{ $isOwner ? 'text' : 'number' }}">
                <thead>
                    <tr>
                        @foreach ([$isOwner ? 'Organizer' : 'Booking ID', 'Venue', 'Requested on', 'Status'] as $column => $label)
                            <th scope="col" @if ($column === 2) aria-sort="descending" @endif>
                                <button type="button" class="convene-booking-sort" data-booking-sort="{{ $column }}" @disabled($recentBookings->isEmpty())>
                                    <span>{{ __($label) }}</span>
                                    <span class="convene-booking-sort-arrow" aria-hidden="true"></span>
                                </button>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentBookings as $booking)
                        <tr data-booking-row data-requested-at="{{ $booking->created_at?->getTimestamp() }}">
                            <td><a href="{{ route($routePrefix.'bookings.show', $booking) }}">{{ $isOwner ? ($booking->customer?->name ?? 'Organizer unavailable') : $booking->id }}</a></td>
                            <td><span class="convene-booking-venue-name" title="{{ $booking->venue?->name }}">{{ $booking->venue?->name ?? '—' }}</span></td>
                            <td>{{ $booking->created_at?->setTimezone('Asia/Amman')->locale(app()->getLocale())->translatedFormat('d M Y') ?? '—' }}</td>
                            <td><span class="convene-dashboard-badge" data-status="{{ $booking->status }}">{{ __(ucfirst($booking->status)) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4">{{ __('No bookings yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="convene-dashboard-operations">
        <section class="convene-dashboard-card convene-dashboard-payments" aria-labelledby="payments-title">
            <header class="convene-dashboard-header">
                <div>
                    <h2 id="payments-title">{{ __('Payments & :label', ['label' => __($financialLabel)]) }}</h2>
                    <p><span data-revenue-scope>{{ __('All governorates') }}</span> · <span data-current-period>{{ $range['label'] }}</span> · <span data-current-dates>{{ $range['currentDates'] }}</span> {{ __('· Jordan time') }}</p>
                </div>
            </header>
            <dl class="convene-dashboard-finance">
                <div>
                    <dt>{{ __($isOwner ? 'Customer Payments' : 'Paid Amount') }}</dt>
                    <dd class="convene-dashboard-money" data-payments-paid-amount>{{ $formatAmount($totals['paidAmount']) }} {{ __('JOD') }}</dd>
                </div>
                <div>
                    <dt>{{ __($financialLabel) }}</dt>
                    <dd class="convene-dashboard-money" data-payments-financial>{{ $formatAmount($totals['currentTotal']) }} {{ __('JOD') }}</dd>
                </div>
            </dl>
            <h3>{{ __('Payment counts') }} <small data-current-period>{{ $range['label'] }}</small></h3>
            <dl class="convene-dashboard-payment-status">
                @foreach (['paid' => 'Paid', 'pending' => 'Pending', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $status => $label)
                    <div><dt>{{ __($label) }}</dt><dd data-payment-count="{{ $status }}">{{ number_format($totals['paymentCounts'][$status]) }}</dd></div>
                @endforeach
            </dl>
            <p class="convene-revenue-note">{{ __('Paid payments use the payment date. Other statuses use the date the payment record was created.') }}</p>
        </section>

        <section class="convene-dashboard-card convene-dashboard-review" aria-labelledby="venues-review-title">
            <header class="convene-dashboard-header">
                <h2 id="venues-review-title">{{ __('Venues Awaiting Review') }} <span class="convene-dashboard-badge" data-status="pending">{{ number_format($pendingVenues) }}</span></h2>
                <a href="{{ route($routePrefix.'venues.index', ['status' => 'pending']) }}">{{ __('Manage venues') }}</a>
            </header>
            @if ($venuesAwaitingReview->isEmpty())
                <p>{{ __('No venues awaiting review.') }}</p>
            @else
                <ul class="convene-dashboard-venue-list">
                    @foreach ($venuesAwaitingReview as $venue)
                        <li><a href="{{ route($routePrefix.'venues.show', $venue) }}">{{ $venue->name }}</a> <span>{{ $venue->address }}</span></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
