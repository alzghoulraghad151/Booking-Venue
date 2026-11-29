@extends('layouts.users')

@section('title', __('Find your space'))

@php
    use Illuminate\Support\Str;

    // Presentation helpers only: Cloudinary resizing and Arabic labels for the language toggle.
    $img = fn (?string $url, int $w) => $url && str_contains($url, 'res.cloudinary.com/') && ! preg_match('#/upload/[a-z]_#', $url)
        ? preg_replace('#/upload/#', '/upload/w_'.$w.',c_limit,q_auto,f_auto/', $url, 1)
        : $url;
    $cityAr = trans('catalog.cityAr', [], 'ar');
    $ar = fn (?string $city) => $cityAr[Str::lower(trim((string) $city))] ?? $city;
    $typeAr = trans('catalog.typeAr', [], 'ar');
    $tAr = fn (string $name) => $typeAr[Str::lower(trim($name))] ?? $name;

    $locations = collect($locations);
    $occasionCards = collect($occasionCards);
    $heroSlides = $featuredVenues->filter(fn ($v) => $v->images->isNotEmpty())->take(4)->values();
    $cards = $latestPlaces->take(4);
    $favoriteIds = auth()->check() && method_exists(auth()->user(), 'favoriteSpaces')
        ? auth()->user()->favoriteSpaces()->whereIn('spaces.id', $cards->pluck('id'))->pluck('spaces.id')->all()
        : [];
    $totalSpaces = $locations->sum('bookable_space_count');

    // Event types often share one venue photo; give each tile a distinct real photo when that happens.
    $usedImages = [];
    $imagePool = $latestPlaces->flatMap(fn ($p) => $p->images->pluck('image_url'))
        ->merge($featuredVenues->flatMap(fn ($v) => $v->images->pluck('image_url')))
        ->unique()->values();
    $typeImages = $occasionCards->map(function (array $card) use (&$usedImages, $imagePool) {
        $url = $card['image_url'];
        if (in_array($url, $usedImages, true)) {
            $url = $imagePool->first(fn ($u) => ! in_array($u, $usedImages, true)) ?? $url;
        }
        $usedImages[] = $url;

        return $url;
    });
@endphp

@push('styles')
    <meta name="description" content="Find a business venue in Jordan. Explore event spaces by city, event type and guest count with Convene.">
    <link rel="stylesheet" href="{{ asset('css/convene-navy-home.css') }}?v={{ @filemtime(public_path('css/convene-navy-home.css')) }}">
@endpush

@section('content')
<div class="nvh" id="nvh">

    {{-- ================= HERO ================= --}}
    <section class="nvh-hero" id="top" aria-labelledby="nvh-title">
        <div class="nvh-sky" aria-hidden="true"></div>
        <div class="nvh-photos" data-parallax="photos" aria-hidden="true">
            @foreach ($heroSlides as $i => $venue)
                <figure class="{{ $i === 0 ? 'on' : '' }}"><img src="{{ $img($venue->images->first()->image_url, 2000) }}" alt="" @if ($i) loading="lazy" @endif></figure>
            @endforeach
        </div>

        <div class="nvh-headline" data-parallax="headline">
            <h1 id="nvh-title" >{{ __('Book the right venue for your company\'s events in Jordan') }}</h1>
            <p class="nvh-sub" >{{ __('Conference halls, workshop rooms and corporate event spaces in every city of the Kingdom.') }}</p>
        </div>

        <div class="nvh-fog" data-parallax="fog" aria-hidden="true">
            <i style="width:46%;height:70%;left:0;bottom:0;animation-duration:38s"></i>
            <i style="width:40%;height:80%;left:28%;bottom:-10%;animation-duration:44s;animation-delay:-8s"></i>
            <i style="width:50%;height:66%;left:58%;bottom:4%;animation-duration:52s;animation-delay:-20s"></i>
            <i style="width:34%;height:50%;left:84%;bottom:16%;animation-duration:36s;animation-delay:-4s"></i>
            <i style="width:60%;height:40%;left:15%;bottom:-18%;animation-duration:60s"></i>
        </div>

        @if ($heroSlides->count() > 1)
            <div class="nvh-circles" role="group" aria-label="{{ __('Featured venues') }}">
                @foreach ($heroSlides as $i => $venue)
                    <button type="button" class="{{ $i === 0 ? 'on' : '' }}" data-slide="{{ $i }}"
                            data-name="{{ $venue->name }}" data-city="{{ $venue->address }}" data-city-ar="{{ $ar($venue->address) }}"
                            aria-label="{{ $venue->name }}, {{ $venue->address }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}">
                        <img src="{{ $img($venue->images->first()->image_url, 300) }}" alt="">
                    </button>
                @endforeach
            </div>
        @endif

        <div class="nvh-tools">

        </div>

        <div class="nvh-searchbox">
            <form id="landing-search" class="nvh-sbar" action="{{ route('spaces.search') }}" method="GET" aria-label="{{ __('Search event spaces') }}">
                <div class="nvh-field nvh-field--city">
                    <span class="nvh-ic" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
                    <span class="nvh-fl">
                        <label for="landing-address">{{ __('City') }}</label>
                        <input id="landing-address" name="address" type="text" list="landing-locations" placeholder="{{ __('All of Jordan') }}" autocomplete="off">
                        <span class="nvh-city-chevron" aria-hidden="true"></span>
                        <datalist id="landing-locations">
                            @foreach ($locations as $location)
                                <option value="{{ app()->isLocale('ar') ? $ar($location['address']) : $location['address'] }}"></option>
                            @endforeach
                        </datalist>
                    </span>
                    <div class="nvh-city-menu" id="landing-address-menu" hidden>
                        <ul role="listbox" id="landing-address-options" aria-label="{{ __('City') }}"></ul>
                        <p role="status" hidden></p>
                    </div>
                </div>
                <label class="nvh-field">
                    <span class="nvh-ic" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg></span>
                    <span class="nvh-fl">
                        <b >{{ __('Event type') }}</b>
                        <select name="event_type_id" id="landing-type">
                            <option value="" >{{ __('Any type') }}</option>
                            @foreach ($occasionCards as $card)
                                <option value="{{ $card['id'] }}" >{{ app()->isLocale('ar') ? $tAr($card['name']) : $card['name'] }}</option>
                            @endforeach
                        </select>
                    </span>
                </label>
                <label class="nvh-field">
                    <span class="nvh-ic" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.6 3.4-5.5 6.5-5.5s5.7 1.9 6.5 5.5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.6c2 .7 3.2 2.5 3.6 5.4"/></svg></span>
                    <span class="nvh-fl">
                        <b >{{ __('Guests') }}</b>
                        <input id="landing-capacity" name="capacity" type="number" min="1" placeholder="{{ __('How many?') }}">
                    </span>
                </label>
                <input type="hidden" name="lang" value="{{ app()->getLocale() }}" id="landing-lang">
                <div class="nvh-row2">
                    <button type="button" class="nvh-mic" data-nv-voice aria-label="{{ __('Search by voice') }}">
                        <i aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg></i>
                        <span >{{ __('Tell us about your event') }}</span>
                    </button>
                    <button type="submit" class="nvh-go" aria-label="{{ __('Search spaces') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></button>
                </div>
            </form>
            <p class="nvh-hint" >{!! __('Or talk to <b>Nashmi</b>: say the city and the number of guests.') !!}</p>
        </div>

        
        <div class="nvh-count" dir="ltr" aria-hidden="true"><b id="nvh-cnt">01</b> / {{ str_pad((string) max(1, $heroSlides->count()), 2, '0', STR_PAD_LEFT) }}</div>
    </section>

    {{-- ================= SELECTED PLACES ================= --}}
    <section class="nvh-recs" id="recs" aria-labelledby="nvh-recs-title">
        <div class="nvh-wrap">
            <div class="nvh-sh nvh-rv">
                <div>
                    <h2 id="nvh-recs-title" >{!! __('Selected <em>places</em> for your event') !!}</h2>
                    <p >{{ __('Newly added spaces, with real hourly prices.') }}</p>
                </div>
                <a class="nvh-pill" href="{{ route('spaces.search') }}" >{{ __('See all') }}</a>
            </div>

            <div class="nvh-cards">
                @forelse ($cards as $i => $place)
                    @php($isFav = in_array($place->id, $favoriteIds, true))
                    <article class="nvh-card" style="transition-delay:{{ $i * 110 }}ms">
                        <a class="nvh-card__link" href="{{ route('spaces.show', $place) }}" aria-label="{{ $place->name }}">
                            <img src="{{ $img($place->images->first()?->image_url, 700) }}" alt="" loading="lazy">
                        </a>
                        @if ($place->catalog_preview)
                            <span class="nvh-chip">{{ __('Viewing only') }}</span>
                        @elseif ($place->hourly_rate !== null)
                            <span class="nvh-chip" dir="auto"><span >{{ __('From') }}</span> {{ rtrim(rtrim(number_format((float) $place->hourly_rate, 2), '0'), '.') }} <span >{{ __('JOD') }}</span><small> / <span >{{ __('hr') }}</span></small></span>
                        @endif
                        @auth
                            <form class="place-card__favorite-form nvh-heart-form" action="{{ route('spaces.favorite.toggle', $place) }}" method="POST">
                                @csrf
                                <button class="nvh-heart place-card__favorite {{ $isFav ? 'is-active' : '' }}" type="submit" aria-pressed="{{ $isFav ? 'true' : 'false' }}" aria-label="{{ $isFav ? 'Remove from favorites' : 'Add to favorites' }}">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>
                                </button>
                            </form>
                        @else
                            <a class="nvh-heart" href="{{ route('login') }}" aria-label="Sign in to save {{ $place->name }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>
                            </a>
                        @endauth
                        <div class="nvh-card__meta">
                            <h3>{{ $place->name }}</h3>
                            <p>
                                <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg> {{ $place->venue->name }} · <span >{{ app()->isLocale('ar') ? $ar($place->venue->address) : $place->venue->address }}</span></span>
                                @if (! $place->catalog_preview || $place->capacity > 0)
                                    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.6 3.4-5.5 6.5-5.5s5.7 1.9 6.5 5.5"/></svg> <span >{{ __('Up to') }}</span> {{ $place->capacity }} <span >{{ __('guests') }}</span></span>
                                @endif
                            </p>
                            <a class="nvh-card__more" href="{{ route('spaces.show', $place) }}" >{{ __('View details') }}</a>
                        </div>
                    </article>
                @empty
                    <p class="nvh-empty" >{{ __('No active spaces have been added yet.') }}</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- ================= VENUE SHOWCASE ================= --}}
    @if ($featuredVenues->isNotEmpty())
        <section class="nvh-show" id="venues" aria-roledescription="carousel" aria-label="{{ __('Venues') }}">
            <div class="nvh-blur" id="nvh-blur" style="background-image:url('{{ $img($featuredVenues->first()->images->first()?->image_url, 400) }}')" aria-hidden="true"></div>
            <p class="nvh-tag" >{{ __('Venues across Jordan') }}</p>
            <div class="nvh-frame" id="nvh-frame">
                <div class="nvh-slides" aria-hidden="true">
                    @foreach ($featuredVenues as $i => $venue)
                        <div class="{{ $i === 0 ? 'on' : '' }}" style="background-image:url('{{ $img($venue->images->first()?->image_url, 1800) }}')" data-blur="{{ $img($venue->images->first()?->image_url, 400) }}"></div>
                    @endforeach
                </div>
                <div class="nvh-shade" aria-hidden="true"></div>
                <div class="nvh-venue-copy">
                    <div class="nvh-titles" aria-live="polite">
                        @foreach ($featuredVenues as $i => $venue)
                            <h3 class="{{ $i === 0 ? 'cur' : ($i === 1 ? 'nxt' : '') }}" data-i="{{ $i }}">{{ $venue->name }}</h3>
                        @endforeach
                    </div>
                    <div class="nvh-slmeta">
                        @foreach ($featuredVenues as $i => $venue)
                            <p class="{{ $i === 0 ? 'on' : '' }}" data-i="{{ $i }}">
                                <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg> <span >{{ app()->isLocale('ar') ? $ar($venue->address) : $venue->address }}</span></span>
                                <span>{{ $venue->active_spaces_count }} <span >{{ app()->isLocale('ar') ? __('Bookable spaces unit') : Str::plural('bookable space', $venue->active_spaces_count) }}</span></span>
                            </p>
                        @endforeach
                    </div>
                </div>
                <a class="nvh-more" id="nvh-more" href="{{ route('spaces.search', ['venue_id' => $featuredVenues->first()->id]) }}">
                    <i aria-hidden="true"><svg class="nvh-flip" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M5 12h14M13 6l6 6-6 6"/></svg></i>
                    <span >{{ __('Explore spaces') }}</span>
                </a>
                <div class="nvh-slnav">
                    <span id="nvh-si" dir="ltr">01</span>
                    <div class="nvh-bar" aria-hidden="true"><i id="nvh-bar" style="width:{{ 100 / $featuredVenues->count() }}%"></i></div>
                    <span dir="ltr">{{ str_pad((string) $featuredVenues->count(), 2, '0', STR_PAD_LEFT) }}</span>
                    <button type="button" id="nvh-prev" aria-label="{{ __('Previous venue') }}"><svg class="nvh-flip" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M15 6l-6 6 6 6"/></svg></button>
                    <button type="button" id="nvh-next" aria-label="{{ __('Next venue') }}"><svg class="nvh-flip" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M9 6l6 6-6 6"/></svg></button>
                </div>
                <div class="nvh-dcur" id="nvh-dcur" aria-hidden="true"><span><b>‹</b><em >{{ __('DRAG') }}</em><b>›</b></span></div>
            </div>
            <div class="nvh-brandmk" aria-hidden="true">@include('partials.site.logo-mark', ['size' => 18])<span>{{ __('Convene · Jordan') }}</span></div>
            <div class="nvh-thumbs">
                @foreach ($featuredVenues as $i => $venue)
                    <button type="button" class="{{ $i === 0 ? 'on' : '' }}" data-i="{{ $i }}" data-url="{{ route('spaces.search', ['venue_id' => $venue->id]) }}" aria-label="{{ $venue->name }}"><img src="{{ $img($venue->images->first()?->image_url, 120) }}" alt="" loading="lazy"></button>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ================= CITIES ================= --}}
    <section class="nvh-cities" id="cities" aria-labelledby="nvh-cities-title">
        <div class="nvh-wrap">
            <div class="nvh-sh nvh-rv">
                <div>
                    <h2 id="nvh-cities-title">{!! __(':count locations, <em>one</em> platform', ['count' => $locations->count()]) !!}</h2>
                    <p>{{ __('Pick a location to explore its spaces.') }}</p>
                </div>
                <a class="nvh-city-credits" href="{{ asset('images/cities/location-photo-credits.txt') }}">{{ __('Photo credits') }}</a>
            </div>
            @if ($locations->isNotEmpty())
                <div class="nvh-city-slider" data-city-slider>
                    <button class="nvh-city-arrow" type="button" data-city-prev aria-label="{{ __('Show previous locations') }}" aria-controls="nvh-city-track" hidden>
                        <span aria-hidden="true">‹</span>
                    </button>
                    <div class="nvh-crow" id="nvh-city-track" data-city-track role="region" aria-labelledby="nvh-cities-title" tabindex="0">
                        @foreach ($locations as $location)
                            @php($cityImage = 'images/cities/'.Str::slug($location['address']).'.jpg')
                            @php($photo = is_file(public_path($cityImage)) ? asset($cityImage) : $img($location['image_url'], 480))
                            @php($locationName = app()->isLocale('ar') ? $ar($location['address']) : $location['address'])
                            <a class="nvh-city" href="{{ route('spaces.search', ['address' => $location['address']]) }}">
                                @if ($photo)
                                    <span class="nvh-ph"><img src="{{ $photo }}" alt="" loading="lazy" decoding="async"></span>
                                @else
                                    <span class="nvh-ph nvh-ph--mono" aria-hidden="true"><span>{{ $locationName }}</span></span>
                                @endif
                                <b>{{ $locationName }}</b>
                                <small>{{ $location['space_count'] }} {{ app()->isLocale('ar') ? __('Spaces unit') : Str::plural('space', $location['space_count']) }}</small>
                            </a>
                        @endforeach
                    </div>
                    <button class="nvh-city-arrow" type="button" data-city-next aria-label="{{ __('Show more locations') }}" aria-controls="nvh-city-track" hidden>
                        <span aria-hidden="true">›</span>
                    </button>
                </div>
            @else
                <p class="nvh-empty">{{ __('No venue addresses are available yet.') }}</p>
            @endif
        </div>
    </section>

    {{-- ================= EVENT TYPES ================= --}}
    <section class="nvh-types" id="event-types" aria-labelledby="nvh-types-title">
        <div class="nvh-wrap">
            <div class="nvh-sh nvh-rv">
                <div>
                    <h2 id="nvh-types-title" >{!! __('A space for <em>every</em> business occasion') !!}</h2>
                    <p >{{ __('Browse by the kind of event you are planning.') }}</p>
                </div>
            </div>
            <div class="nvh-tgrid">
                @forelse ($occasionCards as $i => $card)
                    <a class="nvh-tile" style="transition-delay:{{ $i * 90 }}ms" href="{{ route('spaces.search', ['event_type_id' => $card['id']]) }}">
                        <img src="{{ $img($typeImages[$i] ?? $card['image_url'], $i ? 800 : 1200) }}" alt="" loading="lazy">
                        <span class="nvh-tile__in">
                            <span>
                                <b >{{ app()->isLocale('ar') ? $tAr($card['name']) : $card['name'] }}</b>
                                @if ($card['description'])
                                    <small>{{ Str::limit($card['description'], 80) }}</small>
                                @endif
                            </span>
                            <span class="nvh-ar" aria-hidden="true"><svg class="nvh-flip" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                        </span>
                    </a>
                @empty
                    <p class="nvh-empty" >{{ __('No event types have available spaces yet.') }}</p>
                @endforelse
            </div>
        </div>
    </section>

 

    {{-- ================= CTA ================= --}}
    <section class="nvh-cta" id="cta" aria-labelledby="nvh-cta-title">
        <div class="nvh-ctaimg" data-parallax="cta" style="background-image:url('{{ $img($featuredVenues->last()?->images->first()?->image_url, 1800) }}')" aria-hidden="true"></div>
        <div class="nvh-fog nvh-fog--top" aria-hidden="true"><i style="width:50%;height:70%;left:5%;bottom:0;animation-duration:40s"></i><i style="width:46%;height:80%;left:45%;bottom:-10%;animation-duration:50s;animation-delay:-12s"></i><i style="width:40%;height:60%;left:80%;bottom:5%;animation-duration:44s"></i></div>
        <div class="nvh-wrap">
            <h2 id="nvh-cta-title" class="nvh-rv" >{!! __('Ready to book<br>your next event?') !!}</h2>
            <p class="nvh-rv" >{{ __('Compare real venues, check availability and pay securely, all in one place.') }}</p>
            <div class="nvh-ctarow nvh-rv">
                <a class="nvh-pill nvh-pill--dark" href="{{ route('spaces.search') }}" >{{ __('Browse all spaces') }}</a>
                @guest
                    @if (Route::has('register'))
                        <a class="nvh-pill" href="{{ route('register') }}" >{{ __('Create an account') }}</a>
                    @endif
                @endguest
            </div>
            <dl class="nvh-facts nvh-rv">
                <div><dt >{{ __('bookable spaces') }}</dt><dd data-count="{{ $totalSpaces }}">{{ $totalSpaces }}</dd></div>
                <div><dt >{{ __('cities') }}</dt><dd data-count="{{ $locations->count() }}">{{ $locations->count() }}</dd></div>
                <div><dt >{{ __('event types') }}</dt><dd data-count="{{ $occasionCards->count() }}">{{ $occasionCards->count() }}</dd></div>
            </dl>
        </div>
    </section>

    {{-- ================= NASHMI (always on, wired to space-voice-search.js) ================= --}}
    <div class="nvh-nash" id="nvh-nash">
        <button type="button" id="voice-search" form="landing-search" class="nvh-face"
                data-url="{{ route('spaces.search.voice') }}" data-csrf="{{ csrf_token() }}" aria-label="{{ __('Talk to Nashmi, the voice search assistant') }}">
            <span class="nvh-face__img" aria-hidden="true"><span lang="ar">نشمي</span></span>
            <span class="nvh-face__m" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg></span>
            <span class="nvh-sr" data-voice-label>{{ __('Talk to Nashmi') }}</span>
        </button>
        <div class="nvh-bub" id="nvh-bub">
            <b >{{ __('Nashmi · your event assistant') }}</b>
            <span id="nvh-tip" dir="auto">{{ __('Tell me the city and the number of guests, and I will find the space.') }}</span>
            <span id="voice-status" role="status" dir="auto"></span>
            <span id="voice-transcript" dir="auto"></span>
        </div>
    </div>

</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/home-address-menu.js') }}" defer></script>
    <script src="{{ asset('js/space-voice-search.js') }}" defer></script>
    <script src="{{ asset('js/space-favorites.js') }}?v={{ filemtime(public_path('js/space-favorites.js')) }}" defer></script>
    <script src="{{ asset('js/convene-navy-home.js') }}?v={{ @filemtime(public_path('js/convene-navy-home.js')) }}" defer></script>
@endpush
