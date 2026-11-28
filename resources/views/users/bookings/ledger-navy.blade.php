@extends('layouts.users')

@section('title', 'My bookings')

{{-- "Ledger with a spine": every booking is one hairline row on a vertical spine.
     Filtering is done on the client (convene-bookings-ledger.js). Icons come from Lucide. --}}

@php
    use Illuminate\Support\Carbon;

    $tz = 'Asia/Amman';
    $stripeReady = str_starts_with((string) config('services.stripe.secret'), 'sk_test_')
        && filled(config('services.stripe.webhook_secret'));

    $rows = $bookings->map(function ($booking) use ($tz) {
        $details = $booking->details;
        $first = $details->first();
        $start = $first?->start_at?->copy()->timezone($tz);
        $end = $details->last()?->end_at?->copy()->timezone($tz);
        $status = $booking->status;
        $group = in_array($status, ['cancelled', 'rejected'], true) ? 'cancelled' : $status;
        $upcoming = $start && $start->isFuture() && $group !== 'cancelled';

        return (object) [
            'booking' => $booking,
            'status' => $status,
            'group' => $group,
            'upcoming' => $upcoming,
            'start' => $start,
            'end' => $end,
            'space' => $first?->space,
            'spaceNames' => $details->map(fn ($d) => $d->space?->name)->filter()->unique()->join(', ') ?: 'Space unavailable',
            'venue' => $booking->venue,
            'guests' => $first?->guests,
            'eventType' => $first?->eventType?->name,
            'layout' => $first?->spaceLayout?->name,
            'package' => $details->map(fn ($d) => $d->package?->name)->filter()->unique()->join(', '),
            'total' => (float) $details->sum('total_price'),
            'paid' => (bool) $booking->has_paid_payment,
            'review' => $booking->review,
        ];
    });

    // Upcoming first (soonest first), then past (newest first).
    $upcomingRows = $rows->where('upcoming', true)->sortBy(fn ($r) => $r->start?->timestamp ?? PHP_INT_MAX)->values();
    $pastRows = $rows->where('upcoming', false)->sortByDesc(fn ($r) => $r->start?->timestamp ?? $r->booking->created_at->timestamp)->values();

    $counts = [
        'all' => $rows->count(),
        'pending' => $rows->where('group', 'pending')->count(),
        'confirmed' => $rows->where('group', 'confirmed')->count(),
        'completed' => $rows->where('group', 'completed')->count(),
        'cancelled' => $rows->where('group', 'cancelled')->count(),
    ];
    $spent = $rows->where('paid', true)->sum('total');
    $money = fn (float $v) => number_format($v, 2);
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-bookings-ledger.css') }}?v={{ @filemtime(public_path('css/convene-bookings-ledger.css')) }}">
@endpush

@section('content')
<div class="nbl" data-ledger>
    {{-- Compact navy band --}}
    <header class="nbl-band">
        <div class="nbl-wrap nbl-band__inner">
            <h1>My bookings</h1>
            <dl class="nbl-stats">
                <div><dt>Upcoming</dt><dd>{{ $upcomingRows->count() }}</dd></div>
                <div><dt>Completed</dt><dd>{{ $counts['completed'] }}</dd></div>
                <div><dt>Total spent</dt><dd><span class="nbl-num">{{ $money($spent) }}</span> <small>JOD</small></dd></div>
            </dl>
        </div>
    </header>

    <nav class="nbl-tabs" aria-label="Filter bookings">
        <div class="nbl-wrap nbl-tabs__inner" role="tablist">
            @foreach (['all' => 'All', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $key => $label)
                <button type="button" class="nbl-tab" role="tab" data-filter="{{ $key }}" aria-selected="{{ $key === 'all' ? 'true' : 'false' }}">
                    {{ $label }} <span class="nbl-tab__count" data-count="{{ $key }}">{{ $counts[$key] }}</span>
                </button>
            @endforeach
        </div>
    </nav>

    <div class="nbl-wrap">
        @if (session('success'))
            <p class="nbl-flash" role="status"><i data-lucide="check"></i> {{ session('success') }}</p>
        @endif
        @foreach (['review', 'booking', 'payment', 'rating', 'comment'] as $field)
            @error($field)
                <p class="nbl-flash nbl-flash--error" role="alert"><i data-lucide="circle-alert"></i> {{ $message }}</p>
            @enderror
        @endforeach
        @if (session('error'))
            <p class="nbl-flash nbl-flash--error" role="alert"><i data-lucide="circle-alert"></i> {{ session('error') }}</p>
        @endif
    </div>

    <section class="nbl-ledger" aria-label="Your bookings">
        <div class="nbl-wrap nbl-spine">
            @foreach (['upcoming' => $upcomingRows, 'past' => $pastRows] as $section => $list)
                @if ($list->isNotEmpty())
                    <p class="nbl-divider" data-divider="{{ $section }}"><span>{{ $section === 'upcoming' ? 'Upcoming' : 'Past' }}</span></p>
                @endif

                @foreach ($list as $row)
                    @php
                        $b = $row->booking;
                        $canCancel = in_array($row->status, ['pending', 'confirmed'], true) && ! $row->paid && $row->upcoming;
                        $canPay = $row->status === 'confirmed' && ! $row->paid && $stripeReady && $b->details->isNotEmpty();
                        $canReview = $row->status === 'completed' && $row->paid && ! $row->review;
                        $statusLabel = ucfirst($row->status);
                        $place = collect([$row->venue?->name, $row->venue?->address])->filter()->join(', ');
                    @endphp
                    <article class="nbl-row nbl-row--{{ $row->group }}" data-group="{{ $row->group }}" data-section="{{ $section }}">
                        <div class="nbl-date" aria-label="{{ $row->start?->format('l j F Y') ?? 'Date to be set' }}">
                            @if ($row->start)
                                <b>{{ $row->start->format('d') }}</b>
                                <span>{{ $row->start->format('M') }} · {{ $row->start->format('D') }}</span>
                                <small>{{ $row->start->format('Y') }}</small>
                            @else
                                <b>—</b>
                            @endif
                        </div>

                        <span class="nbl-node" aria-hidden="true">@if ($row->group === 'completed')<i data-lucide="check"></i>@endif</span>

                        <div class="nbl-z1">
                            <h2 class="nbl-space">{{ $row->spaceNames }}</h2>
                            @if ($place)
                                <p class="nbl-place"><i data-lucide="map-pin"></i> {{ $place }}</p>
                            @endif
                        </div>

                        <ul class="nbl-meta">
                            <li title="Time"><i data-lucide="clock"></i> {{ $row->start ? $row->start->format('H:i').'–'.$row->end?->format('H:i') : '—' }}</li>
                            <li title="Guests"><i data-lucide="users"></i> {{ $row->guests ?: '—' }} guests</li>
                            <li title="Event type"><i data-lucide="briefcase"></i> {{ $row->eventType ?: '—' }}</li>
                            <li title="Layout"><i data-lucide="layout-grid"></i> {{ $row->layout ?: '—' }}</li>
                            <li title="Package"><i data-lucide="package"></i> {{ $row->package ?: '—' }}</li>
                            <li title="Booked on"><i data-lucide="receipt"></i> Booked {{ $b->created_at->timezone($tz)->format('d M Y') }}</li>
                        </ul>

                        <div class="nbl-z3">
                            <p class="nbl-price"><span class="nbl-num">{{ $money($row->total) }}</span> <small>JOD</small></p>
                            <div class="nbl-badges">
                                <span @class(['nbl-pay', 'is-paid' => $row->paid])>{{ $row->paid ? 'Paid' : 'Unpaid' }}</span>

                                {{-- Rate in the status: the "Completed" pill doubles as the rating control --}}
                                @if ($canReview)
                                    <form class="nbl-rate" method="POST" action="{{ route('my-bookings.reviews.store', $b) }}" data-rate>
                                        @csrf
                                        <input type="hidden" name="rating" value="" data-rating>
                                        <span class="nbl-status nbl-status--completed nbl-status--rate">
                                            Completed
                                            <span class="nbl-stars" role="radiogroup" aria-label="Rate this booking">
                                                @for ($s = 1; $s <= 5; $s++)
                                                    <button type="button" class="nbl-star" data-star="{{ $s }}" role="radio" aria-checked="false" aria-label="{{ $s }} {{ Str::plural('star', $s) }}" title="{{ $s }} / 5"><i data-lucide="star"></i></button>
                                                @endfor
                                            </span>
                                        </span>
                                        <span class="nbl-rate__more" hidden data-rate-more>
                                            <label class="nbl-sr" for="review-comment-{{ $b->id }}">Comment</label>
                                            <input id="review-comment-{{ $b->id }}" name="comment" type="text" maxlength="2000" placeholder="Add a comment (optional)">
                                            <button type="submit" class="nbl-icon nbl-icon--solid" title="Submit review" aria-label="Submit review"><i data-lucide="send"></i></button>
                                        </span>
                                    </form>
                                @elseif ($row->group === 'completed' && $row->review)
                                    <span class="nbl-status nbl-status--completed nbl-status--rated" tabindex="0" aria-describedby="review-tip-{{ $b->id }}">
                                        Completed
                                        <span class="nbl-stars is-static" aria-label="Rated {{ $row->review->rating }} out of 5">
                                            @for ($s = 1; $s <= 5; $s++)
                                                <i data-lucide="star" @class(['is-on' => $s <= $row->review->rating])></i>
                                            @endfor
                                        </span>
                                        <span class="nbl-tip" role="tooltip" id="review-tip-{{ $b->id }}">{{ filled($row->review->comment) ? $row->review->comment : 'No comment' }}</span>
                                    </span>
                                    <form method="POST" action="{{ route('my-bookings.reviews.destroy', $b) }}" data-confirm="Delete your review for this booking? This cannot be undone.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="nbl-icon" title="Delete review" aria-label="Delete review"><i data-lucide="trash-2"></i></button>
                                    </form>
                                @else
                                    <span class="nbl-status nbl-status--{{ $row->group }}">{{ $statusLabel }}</span>
                                @endif
                            </div>

                            <div class="nbl-actions">
                                @if ($canPay)
                                    <form method="POST" action="{{ route('my-bookings.checkout', $b) }}">
                                        @csrf
                                        <button type="submit" class="nbl-icon" title="Pay now (USD sandbox)" aria-label="Pay now"><i data-lucide="credit-card"></i></button>
                                    </form>
                                @endif
                                @if ($row->status === 'confirmed' && $row->start)
                                    <button type="button" class="nbl-icon" title="Add to calendar" aria-label="Add to calendar"
                                            data-ics-title="{{ $row->spaceNames }}{{ $row->venue ? ' · '.$row->venue->name : '' }}"
                                            data-ics-start="{{ $row->start->copy()->utc()->format('Ymd\THis\Z') }}"
                                            data-ics-end="{{ ($row->end ?? $row->start)->copy()->utc()->format('Ymd\THis\Z') }}"
                                            data-ics-location="{{ $place }}"
                                            data-ics-id="convene-booking-{{ $b->id }}"><i data-lucide="calendar-plus"></i></button>
                                @endif
                                @if ($canCancel)
                                    <form method="POST" action="{{ route('my-bookings.cancel', $b) }}" data-confirm="Cancel this booking? The venue will be told it is cancelled.">
                                        @csrf
                                        <button type="submit" class="nbl-icon nbl-icon--red" title="Cancel booking" aria-label="Cancel booking"><i data-lucide="circle-x"></i></button>
                                    </form>
                                @endif
                                @if (in_array($row->group, ['completed', 'cancelled'], true) && $row->space)
                                    <a class="nbl-icon" href="{{ route('spaces.show', $row->space) }}" title="Book again" aria-label="Book {{ $row->space->name }} again"><i data-lucide="rotate-ccw"></i></a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            @endforeach

            <p class="nbl-empty" data-empty @if ($rows->isNotEmpty()) hidden @endif>
                <span class="nbl-node" aria-hidden="true"></span>
                <i data-lucide="calendar-x"></i>
                <span data-empty-text>No bookings here yet.</span>
                <a href="{{ route('spaces.search') }}">Browse spaces <i data-lucide="arrow-right"></i></a>
            </p>
        </div>
    </section>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/vendor/lucide.min.js') }}"></script>
    <script src="{{ asset('js/convene-bookings-ledger.js') }}?v={{ @filemtime(public_path('js/convene-bookings-ledger.js')) }}" defer></script>
@endpush
