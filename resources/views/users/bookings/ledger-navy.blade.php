@extends('layouts.users')

@section('title', 'My bookings')

{{-- "Ledger with a spine": every booking is one hairline row on a vertical spine, newest date first.
     A click on a row opens its details in a dialog. Filtering runs on the client
     (convene-bookings-ledger.js). Icons come from Lucide. --}}

@php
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

        return (object) [
            'booking' => $booking,
            'status' => $status,
            'group' => $group,
            'upcoming' => $start && $start->isFuture() && $group !== 'cancelled',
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

    // One continuous list: newest booking date first.
    $rows = $rows->sortByDesc(fn ($r) => $r->start?->timestamp ?? $r->booking->created_at->timestamp)->values();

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
                <div><dt>Upcoming</dt><dd>{{ $rows->where('upcoming', true)->count() }}</dd></div>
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
            @foreach ($rows as $row)
                @php
                    $b = $row->booking;
                    $canCancel = in_array($row->status, ['pending', 'confirmed'], true) && ! $row->paid && $row->upcoming;
                    // Same condition the Stripe checkout accepts: confirmed and not yet paid.
                    $canPay = $row->status === 'confirmed' && ! $row->paid && $stripeReady && $b->details->isNotEmpty();
                    $canReview = $row->status === 'completed' && $row->paid && ! $row->review;
                    $place = collect([$row->venue?->name, $row->venue?->address])->filter()->join(', ');
                    $dateLabel = $row->start?->format('l j F Y') ?? 'Date to be set';
                @endphp
                <article class="nbl-row nbl-row--{{ $row->group }}" data-group="{{ $row->group }}" data-details="details-{{ $b->id }}"
                         tabindex="0" aria-haspopup="dialog" aria-label="{{ $row->spaceNames }}, {{ $dateLabel }}, {{ ucfirst($row->status) }}. Open details">
                    <div class="nbl-date" aria-hidden="true">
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

                    <div class="nbl-z3">
                        <p class="nbl-price"><span class="nbl-num">{{ $money($row->total) }}</span> <small>JOD</small></p>
                        <div class="nbl-badges" data-no-open>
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
                                <span class="nbl-status nbl-status--{{ $row->group }}">{{ ucfirst($row->status) }}</span>
                            @endif
                        </div>

                        <div class="nbl-actions" data-no-open>
                            @include('users.bookings.ledger-actions', ['row' => $row, 'b' => $b, 'place' => $place, 'canCancel' => $canCancel, 'canPay' => $canPay])
                        </div>
                    </div>

                    {{-- Details shown in the dialog --}}
                    <template id="details-{{ $b->id }}">
                        <header class="nbl-dlg__head">
                            <div>
                                <h2 class="nbl-dlg__title" id="nbl-dlg-title">{{ $row->spaceNames }}</h2>
                                @if ($place)
                                    <p class="nbl-place"><i data-lucide="map-pin"></i> {{ $place }}</p>
                                @endif
                            </div>
                            <span class="nbl-status nbl-status--{{ $row->group }}">{{ ucfirst($row->status) }}</span>
                        </header>
                        <dl class="nbl-dlg__grid">
                            <div><dt><i data-lucide="calendar"></i> Date</dt><dd>{{ $row->start?->format('l, j F Y') ?? '—' }}</dd></div>
                            <div><dt><i data-lucide="clock"></i> Time</dt><dd>{{ $row->start ? $row->start->format('H:i').' – '.$row->end?->format('H:i') : '—' }}</dd></div>
                            <div><dt><i data-lucide="users"></i> Guests</dt><dd>{{ $row->guests ?: '—' }}</dd></div>
                            <div><dt><i data-lucide="briefcase"></i> Event type</dt><dd>{{ $row->eventType ?: '—' }}</dd></div>
                            <div><dt><i data-lucide="layout-grid"></i> Layout</dt><dd>{{ $row->layout ?: '—' }}</dd></div>
                            <div><dt><i data-lucide="package"></i> Package</dt><dd>{{ $row->package ?: '—' }}</dd></div>
                            <div><dt><i data-lucide="receipt"></i> Booked on</dt><dd>{{ $b->created_at->timezone($tz)->format('j F Y') }}</dd></div>
                            <div><dt><i data-lucide="wallet"></i> Payment</dt><dd><span @class(['nbl-pay', 'is-paid' => $row->paid])>{{ $row->paid ? 'Paid' : 'Unpaid' }}</span></dd></div>
                            <div class="nbl-dlg__total"><dt><i data-lucide="banknote"></i> Total price</dt><dd><span class="nbl-num">{{ $money($row->total) }}</span> <small>JOD</small></dd></div>
                        </dl>
                        <footer class="nbl-dlg__actions">
                            @if ($canPay)
                                <form method="POST" action="{{ route('my-bookings.checkout', $b) }}" class="nbl-dlg__pay">
                                    @csrf
                                    <button type="submit" class="nbl-btn nbl-btn--pay"><i data-lucide="credit-card"></i> Pay now · {{ $money($row->total) }} JOD</button>
                                </form>
                            @endif
                            @include('users.bookings.ledger-actions', ['row' => $row, 'b' => $b, 'place' => $place, 'canCancel' => $canCancel, 'canPay' => false, 'labels' => true])
                        </footer>
                    </template>
                </article>
            @endforeach

            <p class="nbl-empty" data-empty @if ($rows->isNotEmpty()) hidden @endif>
                <span class="nbl-node" aria-hidden="true"></span>
                <i data-lucide="calendar-x"></i>
                <span data-empty-text>No bookings here yet.</span>
                <a href="{{ route('spaces.search') }}">Browse spaces <i data-lucide="arrow-right"></i></a>
            </p>
        </div>
    </section>

    {{-- One shared, accessible details dialog --}}
    <dialog class="nbl-dlg" aria-labelledby="nbl-dlg-title" data-dialog>
        <button type="button" class="nbl-icon nbl-dlg__close" data-close aria-label="Close details" title="Close"><i data-lucide="x"></i></button>
        <div class="nbl-dlg__body" data-dialog-body></div>
    </dialog>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/vendor/lucide.min.js') }}"></script>
    <script src="{{ asset('js/convene-bookings-ledger.js') }}?v={{ @filemtime(public_path('js/convene-bookings-ledger.js')) }}" defer></script>
@endpush
