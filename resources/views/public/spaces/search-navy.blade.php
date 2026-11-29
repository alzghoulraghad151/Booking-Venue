@extends('layouts.users')

@section('title', __('Find places'))

{{-- Explore spaces C. Parallel to public/spaces/search.blade.php (which has someone else's
     uncommitted edits); PublicSpaceSearchController renders this view. Every filter keeps the
     controller's query parameter names: search, address, event_type_id, capacity, venue_id,
     min_rate, max_rate, sort (and lang/voice for the voice search summary). --}}

@php
    $cl = fn (?string $url, int $w) => $url && str_contains($url, 'res.cloudinary.com/') && ! preg_match('#/upload/[a-z]_#', $url)
        ? preg_replace('#/upload/#', '/upload/w_'.$w.',c_limit,q_auto,f_auto/', $url, 1)
        : $url;
    $query = request()->except(['page']);
    $without = fn (string ...$keys) => route('spaces.search', array_filter(\Illuminate\Support\Arr::except($query, $keys), fn ($v) => $v !== null && $v !== ''));
    $cities = $venues->pluck('address')->filter()->unique()->sort()->values();
    $selectedType = $eventTypes->firstWhere('id', (int) $eventTypeId);

    // One chip per applied filter.
    $chips = collect([
        filled($search) ? ['key' => 'search', 'label' => '“'.$search.'”'] : null,
        filled($address) ? ['key' => 'address', 'label' => __($address)] : null,
        $selectedType ? ['key' => 'event_type_id', 'label' => __($selectedType->name)] : null,
        $capacity !== null ? ['key' => 'capacity', 'label' => __(':n+ guests', ['n' => $capacity])] : null,
        $selectedVenue ? ['key' => 'venue_id', 'label' => $selectedVenue->name] : null,
        $minRate !== null ? ['key' => 'min_rate', 'label' => __('From :n JOD/hr', ['n' => rtrim(rtrim(number_format((float) $minRate, 2), '0'), '.')])] : null,
        $maxRate !== null ? ['key' => 'max_rate', 'label' => __('Up to :n JOD/hr', ['n' => rtrim(rtrim(number_format((float) $maxRate, 2), '0'), '.')])] : null,
    ])->filter()->values();
    $panelCount = collect([$selectedVenue, $minRate, $maxRate])->filter(fn ($v) => $v !== null)->count();
    $sorts = [
        'newest' => __('Recently added'), 'price_low' => __('Price: low to high'), 'price_high' => __('Price: high to low'),
        'capacity' => __('Guest capacity'), 'rating' => __('Top rated'), 'name' => __('Name'),
    ];
    $heart = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>';
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-pagination.css') }}">
    <link rel="stylesheet" href="{{ asset('css/convene-explore-navy.css') }}?v={{ @filemtime(public_path('css/convene-explore-navy.css')) }}">
@endpush

@section('content')
<div class="nex" data-explore data-total="{{ $spaces->total() }}">
    {{-- Search header --}}
    <section class="nex-band" aria-labelledby="nex-title">
        <div class="nex-wrap">
            <h1 id="nex-title">{{ __('Find a space for your event') }}</h1>
            <form class="nex-sbar" action="{{ route('spaces.search') }}" method="GET" role="search">
                <label class="nex-field nex-field--kw">
                    <i data-lucide="search"></i>
                    <span><b>{{ __('Venue or space') }}</b>
                        <input name="search" type="search" value="{{ $search }}" placeholder="{{ __('Name or keyword') }}" autocomplete="off"></span>
                </label>
                <label class="nex-field">
                    <i data-lucide="map-pin"></i>
                    <span><b>{{ __('City') }}</b>
                        <select name="address">
                            <option value="">{{ __('All of Jordan') }}</option>
                            @foreach ($cities as $city)
                                <option value="{{ $city }}" @selected($address === $city)>{{ __($city) }}</option>
                            @endforeach
                        </select></span>
                </label>
                <label class="nex-field">
                    <i data-lucide="briefcase"></i>
                    <span><b>{{ __('Event type') }}</b>
                        <select name="event_type_id">
                            <option value="">{{ __('Any type') }}</option>
                            @foreach ($eventTypes as $eventType)
                                <option value="{{ $eventType->id }}" @selected((string) $eventTypeId === (string) $eventType->id)>{{ __($eventType->name) }}</option>
                            @endforeach
                        </select></span>
                </label>
                <label class="nex-field nex-field--guests">
                    <i data-lucide="users"></i>
                    <span><b>{{ __('Guests') }}</b>
                        <input name="capacity" type="number" min="1" inputmode="numeric" value="{{ $capacity }}" placeholder="{{ __('How many?') }}"></span>
                </label>
                {{-- Keep the filters that live in the side panel and the sort order --}}
                @foreach (['venue_id' => $venueId, 'min_rate' => $minRate, 'max_rate' => $maxRate, 'sort' => $sort !== 'newest' ? $sort : null] as $name => $value)
                    @if ($value !== null && $value !== '')
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endif
                @endforeach
                <button type="submit" class="nex-go"><i data-lucide="search"></i><span>{{ __('Search') }}</span></button>
            </form>
        </div>
    </section>

    {{-- ================= Chips, all filters, sort ================= --}}
    <div class="nex-bar">
        <div class="nex-wrap nex-bar__inner">
            <ul class="nex-chips" aria-label="{{ __('Active filters') }}">
                @forelse ($chips as $chip)
                    <li><a class="nex-chip" href="{{ $without($chip['key']) }}" aria-label="{{ __('Remove filter :f', ['f' => $chip['label']]) }}">{{ $chip['label'] }} <i data-lucide="x"></i></a></li>
                @empty
                    <li class="nex-chips__none">{{ trans_choice(':n space available|:n spaces available', $spaces->total(), ['n' => $spaces->total()]) }}</li>
                @endforelse
                @if ($chips->count() > 1)
                    <li><a class="nex-clear" href="{{ route('spaces.search') }}">{{ __('Clear all') }}</a></li>
                @endif
            </ul>
            <div class="nex-tools">
                <button type="button" class="nex-tool" data-panel-open aria-haspopup="dialog" aria-controls="nex-panel">
                    <i data-lucide="sliders-horizontal"></i> {{ __('All filters') }}
                    @if ($panelCount)<span class="nex-tool__count">{{ $panelCount }}</span>@endif
                </button>
                <form class="nex-sort" action="{{ route('spaces.search') }}" method="GET" data-sort-form>
                    @foreach (\Illuminate\Support\Arr::except($query, ['sort']) as $name => $value)
                        @if (is_scalar($value) && $value !== '')
                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <label class="nex-sr" for="nex-sort">{{ __('Sort by') }}</label>
                    <i data-lucide="arrow-up-down"></i>
                    <select id="nex-sort" name="sort" data-sort>
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit">{{ __('Sort') }}</button></noscript>
                </form>
            </div>
        </div>
    </div>

    <div class="nex-wrap nex-body">
        @if (session('favourite_status'))
            <p class="nex-note" role="status">{{ __(session('favourite_status')) }}</p>
        @endif

        @if ($voiceSummary)
            <section class="nex-voice" aria-live="polite">
                <i data-lucide="mic"></i>
                <div>
                    <p class="nex-voice-intro">{{ $voiceSummaryIntro }}</p>
                    @if (! empty($voiceSummaryItems))
                        <ul class="nex-voice-list">
                            @foreach ($voiceSummaryItems as $item)
                                <li>
                                    <strong>{{ $item['name'] }}</strong>
                                    <span>{{ $isEnglish ? 'at' : 'في' }} {{ $item['venue'] }}</span>
                                    @if ($item['catalog_preview'])
                                        <span class="nex-voice-cap">{{ $isEnglish ? 'Viewing only' : __('Viewing only', [], 'ar') }}</span>
                                    @else
                                        <span class="nex-voice-cap"><i data-lucide="users"></i> {{ $item['capacity'] }} {{ $isEnglish ? 'guests' : 'شخص' }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($voiceSummaryAudioUrl)
                        <audio id="voice-summary-audio" src="{{ $voiceSummaryAudioUrl }}" preload="none"></audio>
                        <button type="button" class="nex-tool" id="voice-summary-play">{{ __('Play summary') }}</button>
                        <p id="voice-summary-status" role="status"></p>
                    @endif
                </div>
            </section>
        @endif

        {{-- ================= Results ================= --}}
        @if ($spaces->isEmpty())
            <p class="nex-empty"><i data-lucide="search-x"></i> {{ __('No spaces match these filters.') }} <a href="{{ route('spaces.search') }}">{{ __('Clear filters') }}</a></p>
        @else
            <section class="nex-grid" aria-label="{{ __('Spaces') }}">
                @foreach ($spaces as $space)
                    @php($image = $space->images->first())
                    @php($isFavorite = in_array($space->id, $favoriteSpaceIds))
                    <article class="nex-tile">
                        @if ($image)
                            <img src="{{ $cl($image->image_url, 1200) }}" alt="" loading="lazy">
                        @endif
                        <a class="nex-tile__link" href="{{ route('spaces.show', $space) }}">
                            <span class="nex-tile__name">{{ $space->name }}</span>
                            <span class="nex-tile__meta">{{ $space->venue->name }}@if ($space->venue->address) · {{ __($space->venue->address) }}@endif @if (! $space->catalog_preview || $space->capacity > 0) · {{ __('up to :n guests', ['n' => $space->capacity]) }}@endif</span>
                        </a>
                        @if ($space->catalog_preview)
                            <span class="nex-price">{{ __('Viewing only') }}</span>
                        @elseif ($space->hourly_rate !== null)
                            <span class="nex-price">{{ rtrim(rtrim(number_format((float) $space->hourly_rate, 2), '0'), '.') }} {{ __('JOD/hr') }}</span>
                        @endif
                        @if ((int) $space->venue_review_count > 0)
                            <span class="nex-rating" aria-label="{{ __('Rated :r out of 5', ['r' => number_format((float) $space->venue_average_rating, 1)]) }}"><i data-lucide="star"></i> {{ number_format((float) $space->venue_average_rating, 1) }}</span>
                        @endif
                        @if (auth()->check() && auth()->user()->role === 'organizer')
                            <form class="place-card__favorite-form nex-heart-form" action="{{ route('spaces.favorite.toggle', $space) }}" method="POST">
                                @csrf
                                <button class="nex-heart place-card__favorite @if ($isFavorite) is-active @endif" type="submit" aria-label="{{ $isFavorite ? __('Remove from favorites') : __('Add to favorites') }}" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}">{!! $heart !!}</button>
                            </form>
                        @elseif (! auth()->check())
                            <a class="nex-heart nex-heart-form" href="{{ route('login') }}" aria-label="{{ __('Sign in to add to favorites') }}">{!! $heart !!}</a>
                        @endif
                    </article>
                @endforeach
            </section>
        @endif

        @include('partials.site.pagination', ['paginator' => $spaces, 'label' => __('Places pages')])
    </div>

    {{-- ================= All filters panel ================= --}}
    <dialog class="nex-panel" id="nex-panel" aria-labelledby="nex-panel-title" data-panel>
        <form action="{{ route('spaces.search') }}" method="GET" data-panel-form>
            <header class="nex-panel__head">
                <h2 id="nex-panel-title">{{ __('All filters') }}</h2>
                <button type="button" class="nex-icon" data-panel-close aria-label="{{ __('Close filters') }}"><i data-lucide="x"></i></button>
            </header>
            <div class="nex-panel__body">
                @foreach (['search' => $search, 'address' => $address, 'event_type_id' => $eventTypeId, 'capacity' => $capacity, 'sort' => $sort !== 'newest' ? $sort : null] as $name => $value)
                    @if ($value !== null && $value !== '')
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endif
                @endforeach

                <fieldset class="nex-group">
                    <legend>{{ __('Price per hour (JOD)') }}</legend>
                    <div class="nex-range">
                        <label><span>{{ __('Min') }}</span><input name="min_rate" type="number" min="0" step="0.01" inputmode="decimal" value="{{ $minRate }}" placeholder="0"></label>
                        <span aria-hidden="true">–</span>
                        <label><span>{{ __('Max') }}</span><input name="max_rate" type="number" min="0" step="0.01" inputmode="decimal" value="{{ $maxRate }}" placeholder="{{ __('Any') }}"></label>
                    </div>
                </fieldset>

                <fieldset class="nex-group">
                    <legend>{{ __('Venue') }}</legend>
                    <select name="venue_id" aria-label="{{ __('Venue') }}">
                        <option value="">{{ __('All venues') }}</option>
                        @foreach ($venues as $venue)
                            <option value="{{ $venue->id }}" @selected((string) $venueId === (string) $venue->id)>{{ $venue->name }}@if ($venue->address) · {{ __($venue->address) }}@endif</option>
                        @endforeach
                    </select>
                </fieldset>
            </div>
            <footer class="nex-panel__foot">
                <button type="button" class="nex-btn nex-btn--ghost" data-panel-clear>{{ __('Clear') }}</button>
                <button type="submit" class="nex-btn nex-btn--navy" data-panel-submit>{{ __('Show') }} <span data-panel-count>{{ $spaces->total() }}</span> {{ __('spaces') }}</button>
            </footer>
        </form>
    </dialog>
</div>
@endsection

@push('scripts')
    @if ($voiceSummary && $voiceSummaryAudioUrl)
        <script type="module" src="{{ asset('js/space-search-summary-audio.js') }}"></script>
    @endif
    <script src="{{ asset('js/space-favorites.js') }}" defer></script>
    <script src="{{ asset('js/vendor/lucide.min.js') }}"></script>
    <script src="{{ asset('js/convene-explore-navy.js') }}?v={{ @filemtime(public_path('js/convene-explore-navy.js')) }}" defer></script>
@endpush
