@extends('layouts.admin')

@section('title', __('Booking #:id', ['id' => $booking->id]))
@section('subtitle', __('Full booking, payment, commission, and review information.'))
@section('hide-layout-heading', '1')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-bookings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/convene-admin-bookings.css') }}?v={{ filemtime(public_path('css/convene-admin-bookings.css')) }}">
@endpush

@section('content')
    <div class="bookings-page admin-bookings-page admin-bookings admin-bookings--details">

        <div class="ob-toolbar">
            <div class="ob-toolbar-main">
                <a class="ob-back" href="{{ route('admin.bookings.index') }}">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5m6-6-6 6 6 6"/></svg>
                    {{ __('Back to bookings') }}
                </a>
                <x-admin.title-row>
                    <h1>@yield('title')</h1>
                    <x-slot:actions>
                        <span class="status-badge status-badge--{{ $booking->status }} ob-status-lg">{{ __(ucfirst($booking->status)) }}</span>
                    </x-slot:actions>
                </x-admin.title-row>
                <p class="ob-subtitle">@yield('subtitle')</p>
            </div>
        </div>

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

        <section class="ob-panel ob-booking-summary" aria-label="{{ __('Booking summary') }}">
            <div class="ob-panel-head">
                <div>
                    <h2>{{ $booking->venue?->name ?? 'Venue unavailable' }}</h2>
                    <p>{{ __('Created :date', ['date' => $booking->created_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? '—']) }}</p>
                </div>
            </div>

            <dl class="ob-facts">
                <div class="ob-fact">
                    <dt>{{ __('Organizer') }}</dt>
                    <dd>
                        {{ $booking->customer?->name ?? '—' }}
                        @if (filled($booking->customer?->email))
                            <a class="ob-organizer-email" href="mailto:{{ $booking->customer->email }}">{{ $booking->customer->email }}</a>
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        <section class="ob-panel ob-panel--table" aria-labelledby="ab-details-title">
            <div class="ob-panel-head ob-panel-head--padded">
                <div>
                    <h2 id="ab-details-title">{{ __('Booking details') }}</h2>
                    <p>{{ __('Each reserved space, event, schedule, and its commission.') }}</p>
                </div>
            </div>

            <div class="ob-table-wrap" tabindex="0" role="region" aria-label="{{ __('Reserved spaces') }}">
                <table class="data-table ob-table ob-table--cards ob-reservations-table">
                    <thead>
                        <tr>
                            <th scope="col" class="ob-reservation-space">{{ __('Space') }}</th>
                            <th scope="col" class="ob-reservation-event">{{ __('Event type') }}</th>
                            <th scope="col">{{ __('Time') }}</th>
                            <th scope="col">{{ __('Guests') }}</th>
                            <th scope="col" class="ob-th-end">{{ __('Total') }}</th>
                            <th scope="col" class="ob-th-end">{{ __('Commission') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($booking->details->sortBy('start_at') as $detail)
                            <tr>
                                <td data-label="{{ __('Space') }}" data-span="full">
                                    <span class="cell-primary">{{ $detail->space?->name ?? '—' }}</span>
                                    @if ($detail->spaceLayout)
                                        <span class="cell-secondary">Layout · {{ $detail->spaceLayout->name }}</span>
                                    @endif
                                </td>
                                <td data-label="{{ __('Event type') }}" data-span="full">
                                    <span class="cell-primary">{{ $detail->eventType?->name ?? '—' }}</span>
                                    <span class="cell-secondary">{{ $detail->package?->name ?? 'Hourly' }}</span>
                                </td>
                                <td data-label="{{ __('Time') }}" class="ob-num">
                                    <span class="cell-primary">{{ $detail->start_at?->locale(app()->getLocale())->translatedFormat('d M Y') ?? '—' }}</span>
                                    <span class="cell-secondary">{{ $detail->start_at?->format('H:i') ?? '—' }}–{{ $detail->end_at?->format('H:i') ?? '—' }}</span>
                                </td>
                                <td data-label="{{ __('Guests') }}" class="ob-num">{{ $detail->guests > 0 ? number_format($detail->guests) : '—' }}</td>
                                <td data-label="{{ __('Total') }}" class="amount ob-num ob-amount ob-td-end">{{ number_format((float) $detail->total_price, 2) }}</td>
                                <td data-label="{{ __('Commission') }}" class="amount ob-num ob-td-end">
                                    <span class="cell-primary">{{ number_format((float) $detail->commission_amount, 2) }}</span>
                                    <span class="cell-secondary">{{ number_format((float) $detail->commission_rate, 2) }}%</span>
                                </td>
                            </tr>
                        @empty
                            <tr class="ob-empty-row">
                                <td colspan="6" data-span="full"><div class="empty-inline">{{ __('No booking details are recorded.') }}</div></td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="ob-totals">
                <div>
                    <span>{{ __('Booking total') }}</span>
                    <strong>{{ number_format((float) $totals['amount'], 2) }} {{ __('JOD') }}</strong>
                </div>
                <div>
                    <span>{{ __('Total commission') }}</span>
                    <strong>{{ number_format((float) $totals['commission'], 2) }} {{ __('JOD') }}</strong>
                </div>
            </div>
        </section>

        <section class="ob-panel ob-panel--table" aria-labelledby="ab-payments-title">
            <div class="ob-panel-head ob-panel-head--padded">
                <div>
                    <h2 id="ab-payments-title">{{ __('Payments') }}</h2>
                    <p>{{ __('Payments are recorded against the booking.') }}</p>
                </div>
                <span class="ob-count">{{ __('Total recorded: :total', ['total' => number_format((float) $totals['payments'], 2)]) }}</span>
            </div>

            <div class="ob-table-wrap" tabindex="0" role="region" aria-label="{{ __('Payments') }}">
                <table class="data-table ob-table ob-table--cards">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Amount') }}</th>
                            <th scope="col">{{ __('Method') }}</th>
                            <th scope="col">{{ __('Status') }}</th>
                            <th scope="col">{{ __('Paid at') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($booking->payments as $payment)
                            <tr>
                                <td data-label="{{ __('Amount') }}" class="amount ob-num ob-amount">
                                    <div class="ob-payment-amount">
                                        {{ number_format((float) $payment->amount, 2) }}
                                        @if (filled($payment->transaction_reference))
                                            <button type="button" class="ob-icon-btn ob-reference-button"
                                                    data-copy-reference
                                                    aria-label="{{ __('Copy payment reference') }}" title="{{ __('Copy payment reference') }}">
                                                <x-admin.table-action-icon name="copy" />
                                            </button>
                                        @endif
                                    </div>
                                    @if (filled($payment->transaction_reference))
                                        <span class="ob-reference-status" role="status"></span>
                                        <input class="ob-reference-fallback" type="text" aria-label="{{ __('Payment reference') }}"
                                               value="{{ $payment->transaction_reference }}" hidden readonly>
                                    @endif
                                </td>
                                <td data-label="{{ __('Method') }}">{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</td>
                                <td data-label="{{ __('Payment status') }}"><span class="status-badge status-badge--{{ $payment->status }}">{{ ucfirst($payment->status) }}</span></td>
                                <td data-label="{{ __('Paid at') }}" class="ob-num">{{ $payment->paid_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr class="ob-empty-row">
                                <td colspan="4" data-span="full"><div class="empty-inline">{{ __('No payment records yet.') }}</div></td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="ob-panel" aria-labelledby="ab-review-title">
            <div class="ob-panel-head">
                <div>
                    <h2 id="ab-review-title">{{ __('Organizer review') }}</h2>
                    <p>{{ __('Reviews appear here when one exists for this booking.') }}</p>
                </div>
            </div>

            @if ($booking->review)
                <div class="ob-review">
                    <div class="ob-review-body">
                        <div class="ob-review-score">
                            <strong>{{ number_format((int) $booking->review->rating, 0) }}</strong>
                            <span>{{ __('out of 5') }}</span>
                        </div>
                        <div class="ob-review-text">
                            <strong class="review-title">{{ __('Booking rating') }}</strong>
                            <p class="review-comment">{{ $booking->review->comment ?: 'No written comment.' }}</p>
                        </div>
                    </div>

                    <form data-delete-message="Delete this review? This cannot be undone." data-delete-action="Delete" action="{{ route('admin.bookings.review.destroy', $booking) }}" method="POST"
                          data-confirm-title="Delete this review?" data-confirm="{{ __('This permanently removes the organizer’s rating and comment. The booking stays.') }}" data-confirm-button="Delete review">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="ob-btn ob-btn--danger">{{ __('Delete review') }}</button>
                    </form>
                </div>
            @else
                <div class="empty-inline">{{ __('No review has been submitted for this booking.') }}</div>
            @endif
        </section>
    </div>
    <script src="{{ asset('js/admin-booking-reference.js') }}?v={{ filemtime(public_path('js/admin-booking-reference.js')) }}" defer></script>
@endsection
