@extends('layouts.owner')

@section('title', __('Booking details'))
@section('subtitle', __('Confirm or reject this booking for your venue.'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-bookings.css') }}?v={{ filemtime(public_path('css/convene-bookings.css')) }}">
@endpush

@section('content')
    @php
        $tz = \App\Http\Requests\PublicBookingDetailsRequest::TIMEZONE;
        $sortedDetails = $booking->details->sortBy('start_at');
        $rate = rtrim(rtrim(number_format($totals['commission_rate'], 2), '0'), '.');
        $paymentLabel = match ($totals['payment_state']) {
            'paid' => 'Paid',
            'not_required' => 'Not required',
            default => $booking->status === 'pending' ? 'Awaiting your decision' : 'Awaiting payment',
        };
        $payoutLabel = match ($totals['payout']) {
            'released' => 'Transferred to you',
            'held' => $booking->status === 'completed' ? 'Awaiting transfer' : 'Held until the event is completed',
            default => $booking->status === 'rejected' ? 'Not applicable' : 'Not paid yet',
        };
    @endphp

    <div class="bookings-page admin-bookings-page owner-booking-page">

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

        <div class="detail-toolbar">
            <a class="button button--quiet" href="{{ route('owner.bookings.index') }}">{{ __('← Back to bookings') }}</a>
            <span class="status-badge status-badge--{{ $booking->status }}">{{ __(ucfirst($booking->status)) }}</span>
        </div>

        <div class="bk-layout">
            {{-- ===== Main column ===== --}}
            <div class="bk-main">

                {{-- Overview --}}
                <section class="panel">
                    <div class="panel-heading">
                        <p class="eyebrow">{{ __('BOOKING DETAILS') }}</p>
                        <h2>{{ $booking->venue?->name ?? 'Venue unavailable' }}</h2>
                        <p>{{ __('Created :date', ['date' => $booking->created_at?->copy()->timezone($tz)->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? '—']) }}</p>
                    </div>

                    <dl class="bk-facts">
                        <div>
                            <dt>{{ __('Organizer') }}</dt>
                            <dd>
                                {{ $booking->customer?->name ?? '—' }}
                                @if ($booking->customer?->email)
                                    <small><a href="mailto:{{ $booking->customer->email }}">{{ $booking->customer->email }}</a></small>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>{{ __('Total guests') }}</dt>
                            <dd>{{ number_format($totals['guests']) }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Payment status') }}</dt>
                            <dd>{{ $paymentLabel }}</dd>
                        </div>
                    </dl>
                </section>

                {{-- Reserved spaces --}}
                <section class="panel">
                    <div class="panel-heading panel-heading--row">
                        <div>
                            <h2>{{ __('Reserved spaces') }}</h2>
                            <p>{{ __('Review every detail before deciding on the booking.') }}</p>
                        </div>
                        <span class="result-count">{{ number_format($booking->details->count()) }} {{ \Illuminate\Support\Str::plural('space', $booking->details->count()) }}</span>
                    </div>

                    <div class="table-scroll dashboard-table-wrap bk-stack" tabindex="0" role="region" aria-label="{{ __('Reserved spaces') }}">
                        <table class="dashboard-table bk-detail-table">
                            <colgroup>
                                <col style="width: 32%">
                                <col style="width: 32%">
                                <col>
                                <col>
                            </colgroup>
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('Space') }}</th>
                                    <th scope="col">{{ __('Event type') }}</th>
                                    <th scope="col">{{ __('Date and time') }}</th>
                                    <th scope="col" class="bk-number">{{ __('Total') }}</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($sortedDetails as $detail)
                                    @php
                                        $detailStart = $detail->start_at?->copy()->timezone($tz);
                                        $detailEnd = $detail->end_at?->copy()->timezone($tz);
                                    @endphp
                                    <tr>
                                        <td data-label="{{ __('Space') }}" data-wide>
                                            <span class="cv-identity-name">{{ $detail->space?->name ?? '—' }}</span>
                                            @if ($detail->spaceLayout)
                                                <span class="cv-identity-subtitle">
                                                    {{ $detail->spaceLayout->name }} · Capacity {{ number_format((int) $detail->spaceLayout->capacity) }}
                                                </span>
                                            @endif
                                        </td>

                                        <td data-label="{{ __('Event type') }}" data-wide>
                                            <span class="cv-identity-name">{{ $detail->eventType?->name ?? '—' }}</span>
                                            <span class="cv-identity-subtitle">
                                                {{ $detail->package?->name ?? ucfirst($detail->pricing_type) }} ·
                                                {{ number_format((float) $detail->unit_price, 2) }} JOD per {{ $detail->pricing_type === 'hourly' ? 'hour' : 'package' }}
                                            </span>
                                        </td>

                                        <td data-label="{{ __('Date and time') }}">
                                            <span class="cv-identity-name">{{ $detailStart?->locale(app()->getLocale())->translatedFormat('d M Y') ?? '—' }}</span>
                                            <span class="cv-identity-subtitle">{{ $detailStart?->format('H:i') ?? '—' }}–{{ $detailEnd?->format('H:i') ?? '—' }}</span>
                                        </td>

                                        <td data-label="{{ __('Total') }}" class="bk-number">{{ number_format((float) $detail->total_price, 2) }} {{ __('JOD') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4">
                                            <div class="empty-inline">{{ __('No booking details are recorded.') }}</div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <x-owner.table-pagination :count="$sortedDetails->count()" />
                </section>

                {{-- Payments --}}
                <section class="panel">
                    <div class="panel-heading panel-heading--row">
                        <div>
                            <h2>{{ __('Payments') }}</h2>
                            <p>{{ __('The organizer pays the full booking amount in one payment.') }}</p>
                        </div>
                        <span class="result-count">{{ __('Paid') }} {{ number_format($totals['paid'], 2) }} {{ __('JOD') }}</span>
                    </div>

                    <div class="table-scroll dashboard-table-wrap bk-stack" tabindex="0" role="region" aria-label="{{ __('Payments') }}">
                        <table class="dashboard-table bk-detail-table bk-payment-table">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('Amount') }}</th>
                                    <th scope="col">{{ __('Paid at') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($booking->payments as $payment)
                                    <tr>
                                        <td data-label="{{ __('Amount') }}">
                                            <div class="bk-payment-amount">
                                                <strong>{{ number_format((float) $payment->amount, 2) }} {{ __('JOD') }}</strong>
                                                @if (filled($payment->transaction_reference))
                                                    <button type="button" class="admin-table-icon" data-copy-reference
                                                            aria-label="{{ __('Copy payment reference') }}" title="{{ __('Copy payment reference') }}">
                                                        <x-admin.table-action-icon name="copy" />
                                                    </button>
                                                @endif
                                            </div>
                                            @if (filled($payment->transaction_reference))
                                                <span class="cv-identity-subtitle" role="status"></span>
                                                <input class="ob-reference-fallback" type="text" aria-label="{{ __('Payment reference') }}"
                                                       value="{{ $payment->transaction_reference }}" hidden readonly>
                                            @endif
                                        </td>
                                        <td data-label="{{ __('Paid at') }}">{{ $payment->paid_at?->copy()->timezone($tz)->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2">
                                            <div class="empty-inline">
                                                @if ($booking->status === 'pending')
                                                    No payment yet. The organizer can pay after you confirm the booking.
                                                @elseif ($booking->status === 'rejected')
                                                    This booking was rejected, so no payment is required.
                                                @else
                                                    Waiting for the organizer to complete the payment.
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <x-owner.table-pagination :count="$booking->payments->count()" />
                </section>
            </div>

            {{-- ===== Side column: decision + money summary ===== --}}
            <aside class="bk-aside" aria-label="{{ __('Decision and earnings') }}">

                @if ($booking->status === 'pending')
                    <section class="panel bk-decision">
                        <p class="eyebrow">{{ __('OWNER DECISION') }}</p>
                        <h2>{{ __('Confirm or reject') }}</h2>
                        <p>{{ __('This decision applies to the entire booking. Confirming checks venue status, capacity, layout, package, and space availability.') }}</p>

                        <div class="bk-decision-actions">
                            <form action="{{ route('owner.bookings.confirm', $booking) }}" method="POST" data-delete-action="Confirm booking" data-delete-tone="primary" data-delete-message="Confirm this whole booking? The organizer will then be able to pay." data-confirm-title="Confirm this booking?">
                                @csrf
                                @method('PATCH')
                                <button class="button button--primary" type="submit">{{ __('Confirm booking') }}</button>
                            </form>

                            <form action="{{ route('owner.bookings.reject', $booking) }}" method="POST" data-delete-action="Reject booking" data-delete-message="Reject this whole booking? This cannot be undone." data-confirm-title="Reject this booking?">
                                @csrf
                                @method('PATCH')
                                <button class="button button--danger" type="submit">{{ __('Reject booking') }}</button>
                            </form>
                        </div>
                    </section>
                @endif

                <section class="panel bk-summary">
                    <div class="panel-heading">
                        <h2>{{ __('Earnings summary') }}</h2>
                        <p>{{ __('Amounts in JOD. Convene deducts a :rate% commission.', ['rate' => $rate]) }}</p>
                    </div>

                    <dl class="bk-summary-list">
                        <div>
                            <dt>{{ __('Booking total') }}</dt>
                            <dd>{{ number_format($totals['amount'], 2) }} {{ __('JOD') }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Amount paid') }}</dt>
                            <dd>{{ number_format($totals['paid'], 2) }} {{ __('JOD') }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Platform commission (:rate%)', ['rate' => $rate]) }}</dt>
                            <dd class="amount--negative">-{{ number_format($totals['commission'], 2) }} {{ __('JOD') }}</dd>
                        </div>
                        <div class="bk-summary-total">
                            <dt>{{ __('Your net earnings') }}</dt>
                            <dd class="amount--positive">{{ number_format($totals['owner_earnings'], 2) }} {{ __('JOD') }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('Payout status') }}</dt>
                            <dd>{{ __($payoutLabel) }}</dd>
                        </div>
                    </dl>

                    <p class="cell-secondary admin-bookings-note">
                        @if ($booking->status === 'rejected')
                            {{ __('No platform commission is charged for rejected bookings.') }}
                        @elseif ($totals['payout'] === 'released')
                            {{ __('The commission was deducted and your share has been transferred.') }}
                        @else
                            {{ __('Commission is calculated from the total booking amount.') }}
                            {{ __('It is an estimate until the booking payment is collected.') }}
                        @endif
                    </p>
                </section>
            </aside>
        </div>
    </div>
    <script src="{{ asset('js/admin-booking-reference.js') }}?v={{ filemtime(public_path('js/admin-booking-reference.js')) }}" defer></script>
@endsection
