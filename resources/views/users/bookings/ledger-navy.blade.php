@extends('layouts.users')

@section('title', __('My bookings'))

@php
    $tz = 'Asia/Amman';
    $stripeReady = str_starts_with((string) config('services.stripe.secret'), 'sk_test_')
        && filled(config('services.stripe.webhook_secret'));

    $spaceNames = fn ($booking) => $booking->details->map(fn ($detail) => $detail->space?->name)
        ->filter()->unique()->join(', ') ?: __('Space unavailable');

    $rows = $bookings->getCollection()->map(function ($booking) use ($tz, $spaceNames) {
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
            'spaceNames' => $spaceNames($booking),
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

    $money = fn (float $v) => number_format($v, 2);
    $scoreWords = array_map(fn ($label) => __($label), [1 => 'Poor', 2 => 'Fair', 3 => 'Good', 4 => 'Very good', 5 => 'Excellent']);
    $reviewable = $bookings->getCollection()->filter(fn ($booking) => $booking->status === 'completed' && $booking->has_paid_payment)
        ->keyBy('id')->union($waitingBooking ? [$waitingBooking->id => $waitingBooking] : []);
    $reviewData = $reviewable->mapWithKeys(fn ($booking) => [$booking->id => [
        'space' => $spaceNames($booking),
        'venue' => $booking->venue?->name,
        'city' => $booking->venue?->address ? __($booking->venue->address) : null,
        'date' => $booking->details->first()?->start_at?->copy()->timezone($tz)->locale(app()->getLocale())->translatedFormat('j M Y'),
        'storeUrl' => route('my-bookings.reviews.store', $booking),
        'deleteUrl' => route('my-bookings.reviews.destroy', $booking),
        'review' => $booking->review ? [
            'rating' => (int) $booking->review->rating,
            'comment' => (string) $booking->review->comment,
            'published' => $booking->review->created_at?->timezone($tz)->locale(app()->getLocale())->translatedFormat('j F Y'),
        ] : null,
    ]]);
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-pagination.css') }}">
    <link rel="stylesheet" href="{{ asset('css/convene-bookings-ledger.css') }}?v={{ @filemtime(public_path('css/convene-bookings-ledger.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/convene-bookings-reviews.css') }}?v={{ @filemtime(public_path('css/convene-bookings-reviews.css')) }}">
@endpush

@section('content')
<div class="nbl" data-ledger>
    <header class="nbl-band">
        <div class="nbl-wrap nbl-band__inner">
            <h1>{{ __('My bookings') }}</h1>
            <dl class="nbl-stats">
                <div><dt>{{ __('Upcoming bookings') }}</dt><dd>{{ $upcoming }}</dd></div>
                <div><dt>{{ __('Completed') }}</dt><dd>{{ $counts['completed'] }}</dd></div>
                <div><dt>{{ __('Total spent') }}</dt><dd><span class="nbl-num">{{ $money($spent) }}</span> <small>{{ __('JOD') }}</small></dd></div>
            </dl>
        </div>
    </header>

    <div class="nbl-tabs">
        <div class="nbl-wrap nbl-tabs__inner">
            <nav class="nbl-filters" aria-label="{{ __('Filter bookings') }}">
                @foreach (['all' => 'All', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $key => $label)
                    <a class="nbl-tab" href="{{ route('my-bookings.index', ['status' => $key, 'sort' => $sort]) }}" @if ($key === $status) aria-current="page" @endif>
                        {{ __($label) }} <span class="nbl-tab__count">{{ $counts[$key] }}</span>
                    </a>
                @endforeach
            </nav>
            <form class="nbl-sort" method="GET" action="{{ route('my-bookings.index') }}">
                <input type="hidden" name="status" value="{{ $status }}">
                <label for="booking-sort">{{ __('Sort by') }}</label>
                <select id="booking-sort" name="sort">
                    @foreach (['newest' => 'Newest added', 'oldest' => 'Oldest added', 'event_date' => 'Event date (latest first)'] as $key => $label)
                        <option value="{{ $key }}" @selected($key === $sort)>{{ __($label) }}</option>
                    @endforeach
                </select>
                <button class="nbl-tab" type="submit">{{ __('Apply') }}</button>
            </form>
        </div>
    </div>

    <div class="nbl-wrap">
        @if (session('success'))
            <p class="nbl-flash" role="status" data-toast-source><i data-lucide="check"></i> {{ __(session('success')) }}</p>
        @endif
        @if ($checkoutPending)
            <p class="nbl-flash" role="status">{{ __('Waiting for Stripe to confirm your payment. Check My Bookings again shortly.') }}</p>
        @endif
        @foreach (['review', 'booking', 'rating', 'comment'] as $field)
            @error($field)
                <p class="nbl-flash nbl-flash--error" role="alert"><i data-lucide="circle-alert"></i> {{ $message }}</p>
            @enderror
        @endforeach
        @if (session('error'))
            <p class="nbl-flash nbl-flash--error" role="alert"><i data-lucide="circle-alert"></i> {{ __(session('error')) }}</p>
        @endif
    </div>

    @if ($waitingBooking)
        <section class="nbr-bar" data-review-bar aria-label="{{ __('Events waiting for your review') }}" hidden>
            <div class="nbl-wrap nbr-bar__inner">
                <button type="button" class="nbr-bar__text" data-review-bar-open>
                    <span class="nbr-bar__icon" aria-hidden="true"><i data-lucide="star"></i></span>
                    <span>
                        <b data-review-bar-title>{{ __($waitingCount === 1 ? ':count event is waiting for your review' : ':count events are waiting for your review', ['count' => $waitingCount]) }}</b>
                        <small data-review-bar-sub></small>
                    </span>
                </button>
                <div class="nbr-bar__stars" role="group" aria-label="{{ __('Rate this event') }}">
                    @for ($s = 1; $s <= 5; $s++)
                        <button type="button" class="nbr-bar__star" data-bar-star="{{ $s }}" aria-label="{{ __('Rate :rating of 5 (:description)', ['rating' => $s, 'description' => __($scoreWords[$s])]) }}" title="{{ $scoreWords[$s] }}"><i data-lucide="star"></i></button>
                    @endfor
                </div>
                <button type="button" class="nbr-later" data-review-later>{{ __('Later') }}</button>
            </div>
        </section>
    @endif

    <section class="nbl-ledger" aria-label="{{ __('Your bookings') }}">
        <div class="nbl-wrap nbl-spine">
            @foreach ($rows as $row)
                @php
                    $b = $row->booking;
                    $canCancel = in_array($row->status, ['pending', 'confirmed'], true) && ! $row->paid && $row->upcoming;
                    // Same condition the Stripe checkout accepts: confirmed and not yet paid.
                    $canPay = $row->status === 'confirmed' && ! $row->paid && $stripeReady && $b->details->isNotEmpty();
                    $canReview = $row->status === 'completed' && $row->paid && ! $row->review;
                    $place = collect([$row->venue?->name, $row->venue?->address ? __($row->venue->address) : null])->filter()->join(app()->isLocale('ar') ? '، ' : ', ');
                    $dateLabel = $row->start?->locale(app()->getLocale())->translatedFormat('l j F Y') ?? __('Date to be set');
                @endphp
                <article class="nbl-row nbl-row--{{ $row->group }}" data-details="details-{{ $b->id }}"
                         tabindex="0" aria-haspopup="dialog" aria-label="{{ $row->spaceNames }}, {{ $dateLabel }}, {{ __(ucfirst($row->status)) }}. {{ __('Open details') }}">
                    <div class="nbl-date" aria-hidden="true">
                        @if ($row->start)
                            <b>{{ $row->start->format('d') }}</b>
                            <span>{{ $row->start->locale(app()->getLocale())->translatedFormat('M') }} · {{ $row->start->locale(app()->getLocale())->translatedFormat('D') }}</span>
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
                        <p class="nbl-price"><span class="nbl-num">{{ $money($row->total) }}</span> <small>{{ __('JOD') }}</small></p>
                        <div class="nbl-badges">
                            <span class="nbl-status nbl-status--{{ $row->group }}">{{ __(ucfirst($row->status)) }}</span>
                            @if ($row->paid && $row->status === 'confirmed')
                                <span class="nbl-pay is-paid">{{ __('Paid') }}</span>
                            @endif
                            @if ($row->review)
                                <span class="nbr-score" title="{{ __('Your rating') }}"><i data-lucide="star"></i> {{ number_format((float) $row->review->rating, 1) }}</span>
                            @endif
                        </div>

                        <div class="nbl-actions" data-no-open>
                            @include('users.bookings.ledger-actions', ['row' => $row, 'b' => $b, 'place' => $place, 'canCancel' => $canCancel, 'canPay' => $canPay])
                            @if ($canReview)
                                <button type="button" class="nbl-icon nbr-rate-btn" data-review-open="{{ $b->id }}" title="{{ __('Rate this event') }}" aria-label="{{ __('Rate this event') }}"><i data-lucide="star"></i><span class="nbr-dot" aria-hidden="true"></span></button>
                            @elseif ($row->review && $reviewData->has($b->id))
                                <button type="button" class="nbl-icon" data-review-view="{{ $b->id }}" title="{{ __('Your review') }}" aria-label="{{ __('Your review') }}"><i data-lucide="message-square"></i></button>
                            @endif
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
                            <span class="nbl-status nbl-status--{{ $row->group }}">{{ __(ucfirst($row->status)) }}</span>
                        </header>
                        <dl class="nbl-dlg__grid">
                            <div><dt><i data-lucide="calendar"></i> {{ __('Date') }}</dt><dd>{{ $row->start?->locale(app()->getLocale())->translatedFormat('l, j F Y') ?? '—' }}</dd></div>
                            <div><dt><i data-lucide="clock"></i> {{ __('Time') }}</dt><dd>{{ $row->start ? $row->start->format('H:i').' – '.$row->end?->format('H:i') : '—' }}</dd></div>
                            <div><dt><i data-lucide="users"></i> {{ __('Guests') }}</dt><dd>{{ $row->guests ?: '—' }}</dd></div>
                            <div><dt><i data-lucide="briefcase"></i> {{ __('Event type') }}</dt><dd>{{ $row->eventType ?: '—' }}</dd></div>
                            <div><dt><i data-lucide="layout-grid"></i> {{ __('Layout') }}</dt><dd>{{ $row->layout ?: '—' }}</dd></div>
                            <div><dt><i data-lucide="package"></i> {{ __('Package') }}</dt><dd>{{ $row->package ?: '—' }}</dd></div>
                            <div><dt><i data-lucide="receipt"></i> {{ __('Booked on') }}</dt><dd>{{ $b->created_at->timezone($tz)->locale(app()->getLocale())->translatedFormat('j F Y') }}</dd></div>
                            <div><dt><i data-lucide="wallet"></i> {{ __('Payment') }}</dt><dd><span @class(['nbl-pay', 'is-paid' => $row->paid])>{{ __($row->paid ? 'Paid' : 'Unpaid') }}</span></dd></div>
                            <div class="nbl-dlg__total"><dt><i data-lucide="banknote"></i> {{ __('Total price') }}</dt><dd><span class="nbl-num">{{ $money($row->total) }}</span> <small>{{ __('JOD') }}</small></dd></div>
                        </dl>
                        @if ($row->review)
                            <section class="nbr-quote nbr-quote--dlg" aria-label="{{ __('Your review') }}">
                                <p class="nbr-label">{{ __('Your review') }}</p>
                                <p class="nbr-quote__stars" aria-label="Rated {{ $row->review->rating }} out of 5">
                                    @for ($s = 1; $s <= 5; $s++)<i data-lucide="star" @class(['is-on' => $s <= $row->review->rating])></i>@endfor
                                    <b>{{ $scoreWords[(int) $row->review->rating] ?? '' }}</b>
                                </p>
                                @if (filled($row->review->comment))
                                    <blockquote>{{ $row->review->comment }}</blockquote>
                                @endif
                                <p class="nbr-quote__meta">{{ __('Published :date', ['date' => $row->review->created_at?->timezone($tz)->locale(app()->getLocale())->translatedFormat('j F Y')]) }}</p>
                                <form method="POST" action="{{ route('my-bookings.reviews.destroy', $b) }}" data-confirm-title="Delete this review?" data-confirm="{{ __('This can\'t be undone. You can write a new review afterwards.') }}" data-confirm-button="Delete review">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="nbl-btn nbl-btn--red"><i data-lucide="trash-2"></i> {{ __('Delete review') }}</button>
                                </form>
                            </section>
                        @endif
                        <footer class="nbl-dlg__actions">
                            @if ($canPay)
                                <form method="POST" action="{{ route('my-bookings.checkout', $b) }}" class="nbl-dlg__pay">
                                    @csrf
                                    <button type="submit" class="nbl-btn nbl-btn--pay"><i data-lucide="credit-card"></i> Pay now · {{ $money($row->total) }} {{ __('JOD') }}</button>
                                </form>
                            @endif
                            @include('users.bookings.ledger-actions', ['row' => $row, 'b' => $b, 'place' => $place, 'canCancel' => $canCancel, 'canPay' => false, 'labels' => true])
                        </footer>
                    </template>
                </article>
            @endforeach

            @if ($rows->isEmpty())
                <p class="nbl-empty">
                    <span class="nbl-node" aria-hidden="true"></span>
                    <i data-lucide="calendar-x"></i>
                    <span>{{ __('No bookings here yet.') }}</span>
                    <a href="{{ route('spaces.search') }}">{{ __('Browse spaces') }} <i data-lucide="arrow-right"></i></a>
                </p>
            @endif
        </div>
        <div class="nbl-wrap">
            @include('partials.site.pagination', ['paginator' => $bookings, 'label' => __('Booking pages')])
        </div>
    </section>

    {{-- One shared, accessible details dialog --}}
    <dialog class="nbl-dlg" aria-labelledby="nbl-dlg-title" data-dialog>
        <button type="button" class="nbl-icon nbl-dlg__close" data-close aria-label="{{ __('Close details') }}" title="{{ __('Close') }}"><i data-lucide="x"></i></button>
        <div class="nbl-dlg__body" data-dialog-body></div>
    </dialog>

    {{-- Review side panel: write (form) or read (your review) --}}
    <dialog class="nbr-panel" aria-labelledby="nbr-title" data-review-panel>
        <header class="nbr-head">
            <p class="nbr-head__meta" data-rp-meta></p>
            <h2 class="nbr-head__title" id="nbr-title" data-rp-space></h2>
            <p class="nbr-head__venue" data-rp-venue></p>
            <button type="button" class="nbr-close" data-rp-close aria-label="{{ __('Close') }}" title="{{ __('Close') }}"><i data-lucide="x"></i></button>
        </header>

        <form class="nbr-form" method="POST" action="" data-rp-form>
            @csrf
            <div class="nbr-body">
                <p class="nbr-label" id="nbr-rating-label">{{ __('Your rating') }}</p>
                <div class="nbr-stars" role="radiogroup" aria-labelledby="nbr-rating-label">
                    @for ($s = 1; $s <= 5; $s++)
                        <button type="button" class="nbr-star" role="radio" aria-checked="false" data-rp-star="{{ $s }}" aria-label="{{ __(':rating of 5, :description', ['rating' => $s, 'description' => __($scoreWords[$s])]) }}"><i data-lucide="star"></i></button>
                    @endfor
                </div>
                <p class="nbr-word" data-rp-word aria-live="polite">{{ __('Choose a rating') }}</p>
                <input type="hidden" name="rating" value="" data-rp-rating>

                <label class="nbr-label" for="nbr-comment">{{ __('Tell others about your event') }} <span>{{ __('(optional)') }}</span></label>
                <textarea id="nbr-comment" name="comment" maxlength="500" rows="5" data-rp-comment placeholder="{{ __('What went well? How was the room, the service, the setup?') }}"></textarea>
                <p class="nbr-count"><span data-rp-count>0</span>/500</p>

                <p class="nbr-note"><i data-lucide="lock"></i> {{ __('Reviews can\'t be edited after publishing. You can delete it and write a new one.') }}</p>
            </div>
            <footer class="nbr-foot">
                <button type="button" class="nbl-btn" data-rp-close>{{ __('Cancel') }}</button>
                <button type="submit" class="nbl-btn nbl-btn--pay nbr-publish" data-rp-publish disabled><i data-lucide="send"></i> {{ __('Publish review') }}</button>
            </footer>
        </form>

        <div class="nbr-read" data-rp-read hidden>
            <div class="nbr-body">
                <section class="nbr-quote">
                    <p class="nbr-label">{{ __('Your review') }}</p>
                    <p class="nbr-quote__stars" data-rp-read-stars>
                        @for ($s = 1; $s <= 5; $s++)<i data-lucide="star" data-rp-read-star="{{ $s }}"></i>@endfor
                        <b data-rp-read-word></b>
                    </p>
                    <blockquote data-rp-read-comment></blockquote>
                    <p class="nbr-quote__meta" data-rp-read-date></p>
                </section>
                <p class="nbr-note"><i data-lucide="lock"></i> {{ __('Reviews can\'t be edited after publishing. You can delete it and write a new one.') }}</p>
            </div>
            <footer class="nbr-foot">
                <form method="POST" action="" data-rp-delete data-confirm-title="Delete this review?" data-confirm="{{ __('This can\'t be undone. You can write a new review afterwards.') }}" data-confirm-button="Delete review">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="nbl-btn nbl-btn--red"><i data-lucide="trash-2"></i> {{ __('Delete review') }}</button>
                </form>
                <button type="button" class="nbl-btn nbl-btn--pay nbr-done" data-rp-close>{{ __('Done') }}</button>
            </footer>
        </div>
    </dialog>

    <p class="nbr-toast" role="status" aria-live="polite" data-toast hidden></p>
    @php
        $reviewPanelData = [
            'reviews' => $reviewData,
            'waiting' => $waitingBooking ? [$waitingBooking->id] : [],
            'words' => array_map(fn ($word) => __($word), $scoreWords),
        ];
    @endphp
    <script type="application/json" id="nbr-data">@json($reviewPanelData)</script>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/vendor/lucide.min.js') }}"></script>
    <script src="{{ asset('js/convene-bookings-ledger.js') }}?v={{ @filemtime(public_path('js/convene-bookings-ledger.js')) }}" defer></script>
    <script src="{{ asset('js/convene-bookings-reviews.js') }}?v={{ @filemtime(public_path('js/convene-bookings-reviews.js')) }}" defer></script>
@endpush
