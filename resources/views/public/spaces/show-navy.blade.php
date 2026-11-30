@extends('layouts.users')

@section('title', $space->name)

{{-- Public space details page (rendered by PublicSpaceDetailsController@show).
     Section order: gallery · title + layouts · capacity · packages ·
     reviews · other spaces · location, with the booking card in a sticky aside.
     The capacity radios and package radios belong to #space-booking-form through
     the `form` attribute, so they are the values sent to bookings.create. --}}

@php
    // Ask Cloudinary for a resized copy (URLs that already carry a transformation are used as-is).
    $cl = fn (?string $url, int $w) => $url && str_contains($url, 'res.cloudinary.com/') && ! preg_match('#/upload/[a-z]_#', $url)
        ? preg_replace('#/upload/#', '/upload/w_'.$w.',c_limit,q_auto,f_auto/', $url, 1)
        : $url;

    // Gallery: photos of this space only (primary first).
    $gallery = $images->pluck('image_url')->values();

    // Short layout name ("Theatre"); the full stored name stays for screen readers.
    $layoutLabel = fn ($layout): string => __($layout->shortName($space->name));

    $selectedLayoutId = (string) old('space_layout_id', request()->query('space_layout_id', $layouts->first()?->id));
    $selectedPackageId = (string) old('package_id', '');
    $selectedEventTypeId = old('event_type_id', request()->query('event_type_id'));
    $viewer = auth()->user();
    $canStartBooking = $viewer === null || ($viewer->role === 'organizer' && $viewer->status === 'active');

    $reviewCount = $reviews->count();
    $avgRating = $reviewCount ? round((float) $reviews->avg('rating'), 1) : null;
    $ratingSpread = collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($star) => [$star => $reviews->where('rating', $star)->count()]);
    $reviewerName = function ($review): string {
        $parts = preg_split('/\s+/', trim((string) $review->booking?->customer?->name)) ?: [];
        if (($parts[0] ?? '') === '') {
            return __('Convene guest');
        }

        return $parts[0].(isset($parts[1]) ? ' '.Str::upper(Str::substr($parts[1], 0, 1)).'.' : '');
    };

    $duration = function (int $minutes): string {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return trim(($hours ? $hours.' '.__(Str::plural('hour', $hours)) : '').($rest ? ' '.$rest.' '.__('min') : ''));
    };

    // Pin when the owner set one; otherwise the street + city (closer than the city alone).
    $hasMapPin = $venue->hasCoordinates();
    $mapAddress = collect([$venue->street_address, $venue->address, 'Jordan'])->filter()->implode(', ');
    $addressLine = collect([$venue->street_address, $venue->address, 'Jordan'])->filter()->map(fn ($part) => __($part))
        ->implode(app()->isLocale('ar') ? '، ' : ', ');
    $mapQuery = $hasMapPin
        ? $venue->latitude.','.$venue->longitude
        : $venue->name.', '.$mapAddress;
    $mapEmbed = 'https://maps.google.com/maps?q='.rawurlencode($hasMapPin ? $mapQuery : $mapAddress)
        .'&z='.($hasMapPin ? 15 : ($venue->street_address ? 14 : 11)).'&output=embed';
    $mapOpen = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($mapQuery);
    $mapDirections = 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($mapQuery);

    $sections = collect([
        'capacity' => 'Capacity',
        'packages' => $space->catalog_preview ? null : 'Packages',
        'reviews' => 'Reviews',
        'other-spaces' => $otherSpaces->isNotEmpty() ? 'Other spaces' : null,
        'location' => 'Location',
    ])->filter();
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-detail-pages.css') }}?v={{ @filemtime(public_path('css/convene-detail-pages.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/space-details-navy.css') }}?v={{ @filemtime(public_path('css/space-details-navy.css')) }}">
@endpush

@section('content')
<div class="cv-detail sd" data-space-page>
    <div class="cv-wrap">
        <nav class="sd-crumbs" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ route('spaces.search') }}">{{ __('Explore spaces') }}</a>
            <span aria-hidden="true">/</span>
            @if (Route::has('public.venues.show'))
                <a href="{{ route('public.venues.show', $venue) }}">{{ $venue->name }}</a>
            @else
                <span>{{ $venue->name }}</span>
            @endif
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ $space->name }}</span>
        </nav>

        {{-- ================= 1 · Gallery ================= --}}
        <section class="sd-gallery" aria-label="{{ __('Photos of :space', ['space' => $space->name]) }}">
            @forelse ($gallery->take(1) as $photo)
                <button type="button" class="sd-gallery__photo" data-gallery-open="{{ $loop->index }}"
                        aria-label="{{ __('Open photo :number of :count', ['number' => $loop->iteration, 'count' => $gallery->count()]) }}">
                    <img src="{{ $cl($photo, $loop->first ? 2000 : 1000) }}"
                         alt="{{ __(':space — photo :number', ['space' => $space->name, 'number' => $loop->iteration]) }}"
                         @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                </button>
            @empty
                <div class="sd-gallery__empty">
                    @include('public.spaces.partials.icon', ['name' => 'camera'])
                    <p>{{ __('No photos have been added for this space yet.') }}</p>
                </div>
            @endforelse

            @if ($gallery->isNotEmpty())
                <button type="button" class="sd-gallery__all" data-gallery-open="0">
                    @include('public.spaces.partials.icon', ['name' => 'camera'])
                    {{ __('See all') }} {{ $gallery->count() }} {{ __(Str::plural('photo', $gallery->count())) }}
                </button>
            @endif
        </section>

        @if ($gallery->count() > 1)
            <div class="sd-thumbs" aria-label="{{ __('All photos') }}">
                @foreach ($gallery as $photo)
                    <button type="button" class="sd-thumb" data-space-thumb="{{ $cl($photo, 1600) }}"
                            data-photo-index="{{ $loop->index }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                            aria-label="{{ __('Open photo :number of :count', ['number' => $loop->iteration, 'count' => $gallery->count()]) }}"
                            data-photo-alt="{{ __(':space — photo :number', ['space' => $space->name, 'number' => $loop->iteration]) }}">
                        <img src="{{ $cl($photo, 240) }}" alt="" loading="lazy">
                    </button>
                @endforeach
            </div>
        @endif

        @if ($gallery->isNotEmpty())
            <dialog class="sd-lightbox" data-gallery-dialog aria-label="{{ __('All photos') }}">
                <header class="sd-lightbox__bar">
                    <p><strong>{{ $space->name }}</strong> · {{ $gallery->count() }} {{ __(Str::plural('photo', $gallery->count())) }}</p>
                    <button type="button" class="sd-icon-btn" data-dialog-close aria-label="{{ __('Close photos') }}">
                        @include('public.spaces.partials.icon', ['name' => 'close'])
                    </button>
                </header>
                <div class="sd-lightbox__grid">
                    @foreach ($gallery as $photo)
                        <figure id="sd-photo-{{ $loop->index }}">
                            <img src="{{ $cl($photo, 1600) }}" alt="{{ __(':space — photo :number', ['space' => $space->name, 'number' => $loop->iteration]) }}" loading="lazy">
                        </figure>
                    @endforeach
                </div>
            </dialog>
        @endif

        <div class="sd-layout">
            <div class="sd-main">
                {{-- ================= 2 · Title + layout picker ================= --}}
                <section class="sd-intro" aria-labelledby="space-title">
                    <div class="sd-intro__info">
                        <p class="sd-kicker">
                            @include('public.spaces.partials.icon', ['name' => 'pin'])
                            {{ __(':city, :country', ['city' => __($venue->address), 'country' => __('Jordan')]) }}
                        </p>
                        <h1 id="space-title">{{ $space->name }}</h1>
                        <p class="sd-intro__venue">
                            {{ __('at') }}
                            @if (Route::has('public.venues.show'))
                                <a href="{{ route('public.venues.show', $venue) }}">{{ $venue->name }}</a>
                            @else
                                <strong>{{ $venue->name }}</strong>
                            @endif
                        </p>
                        <a class="sd-rating" href="#reviews">
                            @if ($avgRating !== null)
                                <span class="sd-stars" role="img" aria-label="{{ __('Rated :r out of 5', ['r' => number_format($avgRating, 1)]) }}">
                                    @for ($star = 1; $star <= 5; $star++)
                                        <span aria-hidden="true" @class(['is-on' => $star <= round($avgRating)])>★</span>
                                    @endfor
                                </span>
                                <strong>{{ number_format($avgRating, 1) }}</strong>
                                <span>· {{ app()->isLocale('ar') ? __(':count reviews', ['count' => $reviewCount]) : $reviewCount.' '.Str::plural('review', $reviewCount) }}</span>
                            @else
                                <span class="sd-stars" aria-hidden="true">@for ($star = 1; $star <= 5; $star++)<span>★</span>@endfor</span>
                                <span>{{ __('No reviews yet') }}</span>
                            @endif
                        </a>
                    </div>

                    @if ($layouts->isNotEmpty())
                        <div class="sd-intro__layouts" role="group" aria-label="{{ __('Layouts for this space') }}">
                            @foreach ($layouts->take(2) as $layout)
                                @php($label = $layoutLabel($layout))
                                <button type="button" class="sd-chip" data-layout-pick="{{ $layout->id }}"
                                        aria-pressed="{{ $selectedLayoutId === (string) $layout->id ? 'true' : 'false' }}"
                                        aria-label="{{ $label }} layout, up to {{ $layout->capacity }} guests. Show in capacity">
                                    @include('public.spaces.partials.icon', ['name' => $layout->iconName(), 'class' => 'sd-chip__icon'])
                                    <span class="sd-chip__text">
                                        <strong>{{ $label }}</strong>
                                        <span>{{ __('Up to') }} {{ $layout->capacity }}</span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </section>

                @if (filled($space->description))
                    <p class="sd-about">{{ $space->description }}</p>
                @endif

                <nav class="sd-tabs" aria-label="{{ __('On this page') }}">
                    @foreach ($sections as $id => $label)
                        <a href="#{{ $id }}">{{ __($label) }}</a>
                    @endforeach
                </nav>

                {{-- ================= 3 · Capacity ================= --}}
                <section class="sd-section" id="capacity" aria-labelledby="capacity-heading">
                    <header class="sd-section__head">
                        <h2 id="capacity-heading">{{ __('Capacity') }}</h2>
                        @unless ($space->catalog_preview)
                            <p>{{ __('Choose how the room is set up. Your choice carries into the booking.') }}</p>
                        @endunless
                    </header>

                    @if ($space->catalog_preview)
                        <p class="sd-note">{{ $space->capacity > 0 ? __('up to :n guests', ['n' => $space->capacity]) : __('Capacity to be confirmed') }}</p>
                    @elseif ($layouts->isEmpty())
                        <p class="sd-empty">{{ __('The venue hasn\'t added layouts for this space yet.') }}</p>
                    @else
                        <p class="sd-filter-note" data-layout-filter-note hidden></p>
                        <p class="sd-empty" data-layout-empty hidden></p>
                        <fieldset class="sd-capacity" data-layout-fieldset>
                            <legend class="sd-sr">{{ __('Choose one layout') }}</legend>
                            @foreach ($layouts as $layout)
                                @php($label = $layoutLabel($layout))
                                <label class="sd-capacity__option" id="layout-option-{{ $layout->id }}"
                                       data-layout-option
                                       data-layout-label="{{ $label }}"
                                       data-layout-capacity="{{ $layout->capacity }}"
                                       data-event-types="{{ implode(' ', $layout->eventTypes->modelKeys()) }}">
                                    <input type="radio" name="space_layout_id" value="{{ $layout->id }}"
                                           form="space-booking-form" required
                                           @checked($selectedLayoutId === (string) $layout->id)>
                                    <span class="sd-capacity__radio" aria-hidden="true"></span>
                                    @include('public.spaces.partials.icon', ['name' => $layout->iconName(), 'class' => 'sd-capacity__icon'])
                                    <span class="sd-capacity__name">
                                        <strong>{{ $label }}</strong>
                                        <span class="sd-sr">{{ $layout->name }}</span>
                                        @if ($layout->eventTypes->isNotEmpty())
                                            <small>Suits {{ $layout->eventTypes->pluck('name')->implode(', ') }}</small>
                                        @endif
                                        <small class="sd-capacity__warn" data-layout-warn hidden></small>
                                    </span>
                                    <span class="sd-capacity__count">
                                        @include('public.spaces.partials.icon', ['name' => 'users'])
                                        <strong>{{ $layout->capacity }}</strong>
                                        <span>{{ __('guests') }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </fieldset>
                        <p class="sd-note">{{ __('The space holds up to :capacity guests. The guest count of a booking is the capacity of the chosen layout.', ['capacity' => $space->capacity]) }}</p>
                    @endif
                    @error('space_layout_id') <p class="sd-alert" role="alert">{{ $message }}</p> @enderror
                </section>

                {{-- ================= 4 · Offers & packages ================= --}}
                @unless ($space->catalog_preview)
                <section class="sd-section" id="packages" aria-labelledby="packages-heading">
                    <header class="sd-section__head">
                        <h2 id="packages-heading">{{ __('Offers & packages') }}</h2>
                        <p>{{ __('Packages are optional. Book the space on its own, or add a package from the venue.') }}</p>
                    </header>

                    @if ($packages->isEmpty())
                        <p class="sd-empty">{{ __('The venue hasn\'t published packages for this space. You can book the space on its own.') }}</p>
                    @else
                        {{-- Each option shows only what the owner publishes for a package:
                             name, price, duration, min–max guests, event types, description and
                             included services. "Space only" is the default (no package). --}}
                        <p class="sd-filter-note" data-package-filter-note hidden></p>
                        <p class="sd-empty" data-package-empty hidden></p>
                        <fieldset class="sd-offers">
                            <legend class="sd-sr">{{ __('Choose a package (optional)') }}</legend>

                            <label class="sd-offer sd-offer--none">
                                <input type="radio" name="package_choice" value="" form="space-booking-form" data-no-package
                                       @checked(! $packages->contains(fn ($package) => (string) $package->id === $selectedPackageId))>
                                <span class="sd-offer__radio" aria-hidden="true"></span>
                                <span class="sd-offer__body">
                                    <strong class="sd-offer__name">{{ __('Space only') }}</strong>
                                    <span class="sd-offer__desc">{{ __('No package. You pay the hourly rate for the time you book.') }}</span>
                                </span>
                                <span class="sd-offer__price">
                                    <strong>{{ number_format((float) $space->hourly_rate, 2) }}</strong> {{ __('JOD') }}
                                    <small>{{ __('per hour') }}</small>
                                </span>
                            </label>

                            @foreach ($packages as $package)
                                @php($services = $package->items->whereNull('space_id')->values())
                                <div class="sd-offer" data-package
                                     data-event-types="{{ implode(' ', $package->eventTypes->modelKeys()) }}"
                                     data-min-guests="{{ $package->min_guests }}"
                                     data-max-guests="{{ $package->max_guests }}"
                                     data-package-name="{{ $package->name }}">
                                    <label class="sd-offer__pick" for="package-choice-{{ $package->id }}">
                                        <input type="radio" id="package-choice-{{ $package->id }}" name="package_choice" value="{{ $package->id }}" form="space-booking-form"
                                               @checked($selectedPackageId === (string) $package->id)>
                                        <span class="sd-offer__radio" aria-hidden="true"></span>
                                        <span class="sd-offer__body">
                                            <strong class="sd-offer__name">{{ $package->name }}</strong>
                                            @if ($package->eventTypes->isNotEmpty())
                                                <span class="sd-offer__tags">
                                                    @foreach ($package->eventTypes as $packageEventType)
                                                        <span>{{ __($packageEventType->name) }}</span>
                                                    @endforeach
                                                </span>
                                            @endif
                                            @if (filled($package->description))
                                                <span class="sd-offer__desc">{{ Str::limit($package->description, 160) }}</span>
                                            @endif
                                            <span class="sd-offer__warn" data-package-warn hidden></span>
                                            <span class="sd-offer__facts">
                                                <span>@include('public.spaces.partials.icon', ['name' => 'clock']) {{ $duration((int) $package->duration_minutes) }}</span>
                                                <span>@include('public.spaces.partials.icon', ['name' => 'users']) {{ $package->min_guests }}–{{ $package->max_guests }} {{ __('guests') }}</span>
                                            </span>
                                            @if ($services->isNotEmpty())
                                                <span class="sd-offer__services">
                                                    @foreach ($services->take(4) as $service)
                                                        <span>@include('public.spaces.partials.icon', ['name' => 'check']) {{ $service->name }}</span>
                                                    @endforeach
                                                    @if ($services->count() > 4)
                                                        <span class="sd-offer__more">+{{ $services->count() - 4 }} more</span>
                                                    @endif
                                                </span>
                                            @endif
                                        </span>
                                        <span class="sd-offer__price">
                                            <strong>{{ number_format((float) $package->price, 2) }}</strong> {{ __('JOD') }}
                                            <small>{{ __('package price') }}</small>
                                        </span>
                                    </label>
                                    <button type="button" class="sd-link-btn sd-offer__details" data-dialog-open="package-dialog-{{ $package->id }}">{{ __('Details') }}</button>

                                    <dialog class="sd-dialog" id="package-dialog-{{ $package->id }}" aria-labelledby="package-dialog-{{ $package->id }}-title">
                                        <header class="sd-dialog__head">
                                            <h3 id="package-dialog-{{ $package->id }}-title">{{ $package->name }}</h3>
                                            <button type="button" class="sd-icon-btn" data-dialog-close aria-label="{{ __('Close') }}">
                                                @include('public.spaces.partials.icon', ['name' => 'close'])
                                            </button>
                                        </header>
                                        <dl class="sd-dialog__facts">
                                            <div><dt>{{ __('Price') }}</dt><dd>{{ number_format((float) $package->price, 2) }} {{ __('JOD') }}</dd></div>
                                            <div><dt>{{ __('Duration') }}</dt><dd>{{ $duration((int) $package->duration_minutes) }}</dd></div>
                                            <div><dt>{{ __('Guests') }}</dt><dd>{{ $package->min_guests }}–{{ $package->max_guests }}</dd></div>
                                        </dl>
                                        @if ($package->eventTypes->isNotEmpty())
                                            <h4>{{ __('Event types') }}</h4>
                                            <p>{{ $package->eventTypes->pluck('name')->implode(', ') }}</p>
                                        @endif
                                        @if (filled($package->description))
                                            <h4>{{ __('Description') }}</h4>
                                            <p>{{ $package->description }}</p>
                                        @endif
                                        @if ($services->isNotEmpty())
                                            <h4>{{ __('Included services') }}</h4>
                                            <ul class="sd-dialog__list">
                                                @foreach ($services as $service)
                                                    <li>@include('public.spaces.partials.icon', ['name' => 'check']) <span>{{ $service->name }}</span></li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </dialog>
                                </div>
                            @endforeach
                        </fieldset>
                    @endif
                    @error('package_id') <p class="sd-alert" role="alert">{{ $message }}</p> @enderror
                </section>

                @endunless

                {{-- ================= 5 · Reviews ================= --}}
                <section class="sd-section" id="reviews" aria-labelledby="reviews-heading">
                    <header class="sd-section__head">
                        <h2 id="reviews-heading">{{ __('Reviews') }}</h2>
                    </header>

                    @if ($reviewCount === 0)
                        <p class="sd-empty">{{ __('No reviews yet. Reviews come from organizers who completed and paid for a booking here.') }}</p>
                    @else
                        <div class="sd-review-summary">
                            <div class="sd-review-summary__score">
                                <strong>{{ number_format($avgRating, 1) }}</strong>
                                <span class="sd-stars" role="img" aria-label="Rated {{ number_format($avgRating, 1) }} out of 5">
                                    @for ($star = 1; $star <= 5; $star++)
                                        <span aria-hidden="true" @class(['is-on' => $star <= round($avgRating)])>★</span>
                                    @endfor
                                </span>
                                <span>{{ app()->isLocale('ar') ? __(':count reviews', ['count' => $reviewCount]) : $reviewCount.' '.Str::plural('review', $reviewCount) }}</span>
                            </div>
                            <ul class="sd-review-summary__bars" aria-label="{{ __('Rating breakdown') }}">
                                @foreach ($ratingSpread as $star => $count)
                                    <li>
                                        <span>{{ $star }} ★</span>
                                        <span class="sd-bar"><span style="width: {{ $reviewCount ? round($count / $reviewCount * 100) : 0 }}%"></span></span>
                                        <span>{{ $count }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="sd-reviews" id="reviews-list">
                            @foreach ($reviews as $review)
                                @php($eventTypeName = $review->booking?->details?->first()?->eventType?->name)
                                <article class="sd-review" @if ($loop->index >= 5) data-review-extra hidden @endif>
                                    <header class="sd-review__head">
                                        <span class="sd-review__avatar" aria-hidden="true">{{ Str::upper(Str::substr($reviewerName($review), 0, 1)) }}</span>
                                        <div>
                                            <strong>{{ $reviewerName($review) }}</strong>
                                            <span class="sd-review__meta">
                                                @if ($review->created_at)<time datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->format('j M Y') }}</time>@endif
                                                @if ($eventTypeName) · {{ $eventTypeName }} @endif
                                            </span>
                                        </div>
                                        <span class="sd-review__score" aria-label="{{ $review->rating }} out of 5">
                                            <span aria-hidden="true">★</span> {{ number_format($review->rating, 1) }}
                                        </span>
                                    </header>
                                    @if (filled($review->comment))
                                        <p>{{ $review->comment }}</p>
                                    @endif
                                    <p class="sd-review__verified">@include('public.spaces.partials.icon', ['name' => 'shield']) {{ __('Verified booking') }}</p>
                                </article>
                            @endforeach
                        </div>

                        @if ($reviewCount > 5)
                            <button type="button" class="sd-outline-btn" data-reviews-toggle aria-controls="reviews-list" aria-expanded="false"
                                    data-label-more="Show all {{ $reviewCount }} reviews" data-label-less="Show fewer reviews">
                                Show all {{ $reviewCount }} reviews
                            </button>
                        @endif
                    @endif
                </section>

                {{-- ================= 6 · Other spaces ================= --}}
                @if ($otherSpaces->isNotEmpty())
                    <section class="sd-section" id="other-spaces" aria-labelledby="other-heading">
                        <header class="sd-section__head">
                            <h2 id="other-heading">{{ __('Other spaces at :venue', ['venue' => $venue->name]) }}</h2>
                        </header>
                        <div class="sd-others">
                            @foreach ($otherSpaces as $other)
                                @php($otherImage = $other->images->first())
                                @php($otherRating = $otherRatings->get($other->id))
                                <a class="sd-other" href="{{ route('spaces.show', $other) }}">
                                    <span class="sd-other__photo">
                                        @if ($otherImage)
                                            <img src="{{ $cl($otherImage->image_url, 700) }}" alt="" loading="lazy">
                                        @else
                                            @include('public.spaces.partials.icon', ['name' => 'camera'])
                                        @endif
                                        @if ($otherRating)
                                            <span class="sd-other__rating"><span aria-hidden="true">★</span> {{ number_format((float) $otherRating->avg_rating, 1) }} <small>({{ $otherRating->review_count }})</small></span>
                                        @endif
                                    </span>
                                    <span class="sd-other__body">
                                        <strong>{{ $other->name }}</strong>
                                        <span class="sd-other__meta">
                                            <span>@include('public.spaces.partials.icon', ['name' => 'users']) {{ __('Up to') }} {{ $other->capacity }} {{ __('guests') }}</span>
                                            @if ($other->spaceLayouts->isNotEmpty())
                                                <span>{{ $other->spaceLayouts->count() }} {{ Str::plural('layout', $other->spaceLayouts->count()) }}</span>
                                            @endif
                                        </span>
                                        @if ($other->catalog_preview)
                                            <span class="sd-other__price">{{ __('Viewing only') }}</span>
                                        @else
                                            <span class="sd-other__price">{{ __('from') }} <strong>{{ number_format((float) $other->hourly_rate, 0) }} {{ __('JOD') }}</strong> {{ __('/ hour') }}</span>
                                        @endif
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- ================= 7 · Location ================= --}}
                <section class="sd-section" id="location" aria-labelledby="location-heading">
                    <header class="sd-section__head">
                        <h2 id="location-heading">{{ __('Location') }}</h2>
                        <p class="sd-location__line">@include('public.spaces.partials.icon', ['name' => 'pin']) {{ $addressLine }}</p>
                    </header>

                    <div class="sd-location">
                        <iframe class="sd-location__map"
                                src="{{ $mapEmbed }}"
                                title="{{ $hasMapPin ? __('Map showing the location of :venue', ['venue' => $venue->name]) : __('Map showing the :city area', ['city' => __($venue->address)]) }}"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                allowfullscreen></iframe>

                        <div class="sd-location__card">
                            <p class="sd-location__venue">{{ $venue->name }}</p>
                            <p class="sd-location__address">{{ $addressLine }}</p>
                            @unless ($hasMapPin)
                                <p class="sd-location__approx">{{ __('Approximate area. The venue hasn\'t added its exact map position yet.') }}</p>
                            @endunless
                            <div class="sd-location__actions">
                                <a class="sd-solid-btn" href="{{ $mapOpen }}" target="_blank" rel="noopener">
                                    @include('public.spaces.partials.icon', ['name' => 'external']) {{ __('Open in Google Maps') }}
                                </a>
                                @if ($hasMapPin)
                                    <a class="sd-outline-btn" href="{{ $mapDirections }}" target="_blank" rel="noopener">
                                        @include('public.spaces.partials.icon', ['name' => 'directions']) {{ __('Directions') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ================= Booking card ================= --}}
            @if ($space->catalog_preview)
                <aside class="sd-aside" aria-label="{{ __('Viewing only') }}">
                    <div class="sd-book">
                        <div class="sd-book__body">
                            <strong>{{ __('Viewing only') }}</strong>
                            <p>{{ __('Confirm rates and availability with the venue.') }}</p>
                        </div>
                    </div>
                </aside>
            @else
            <aside class="sd-aside" id="booking" aria-label="{{ __('Book this space') }}">
                <form id="space-booking-form" class="sd-book" method="GET" action="{{ route('bookings.create', ['space' => $space]) }}" data-booking-form>
                    <div class="sd-book__head">
                        <p class="sd-book__price"><small>{{ __('from') }}</small> <strong>{{ number_format((float) $space->hourly_rate, 2) }} {{ __('JOD') }}</strong> <small>{{ __('/ hour') }}</small></p>
                        @if ($avgRating !== null)
                            <a class="sd-book__rating" href="#reviews"><span aria-hidden="true">★</span> {{ number_format($avgRating, 1) }} · {{ app()->isLocale('ar') ? __(':count reviews', ['count' => $reviewCount]) : $reviewCount.' '.Str::plural('review', $reviewCount) }}</a>
                        @endif
                    </div>

                    @if (is_string(request()->query('guest_count')))
                        @foreach (['date', 'start_time', 'end_time'] as $field)
                            @if (is_string(request()->query($field)))
                                <input type="hidden" name="{{ $field }}" value="{{ request()->query($field) }}">
                            @endif
                        @endforeach
                    @endif

                    <div class="sd-book__body">
                        @error('guest_count') <p class="sd-alert" role="alert">{{ $message }}</p> @enderror

                        <div class="sd-book__field">
                            <label for="event_type_id">{{ __('Event type') }}</label>
                            <select id="event_type_id" name="event_type_id" required data-event-type @disabled($eventTypes->isEmpty())>
                                <option value="">{{ __($eventTypes->isEmpty() ? 'No event types available.' : 'Select an event type') }}</option>
                                @foreach ($eventTypes as $eventType)
                                    <option value="{{ $eventType->id }}" @selected(is_scalar($selectedEventTypeId) && (string) $selectedEventTypeId === (string) $eventType->id)>{{ __($eventType->name) }}</option>
                                @endforeach
                            </select>
                            @error('event_type_id') <p class="sd-alert" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div class="sd-book__field">
                            <span class="sd-book__label">{{ __('Layout') }}</span>
                            <p class="sd-book__summary" data-layout-summary>{{ __('Choose a layout') }}</p>
                            <a class="sd-book__change" href="#capacity">{{ __('Change layout') }}</a>
                        </div>

                        @if ($packages->isNotEmpty())
                            <div class="sd-book__field">
                                <span class="sd-book__label">{{ __('Package') }}</span>
                                <p class="sd-book__summary" data-package-summary>{{ __('No package') }}</p>
                                <p class="sd-book__note" data-package-note role="status" hidden></p>
                                <span class="sd-book__links">
                                    <a class="sd-book__change" href="#packages">{{ __('Browse packages') }}</a>
                                    <button type="button" class="sd-book__change sd-book__remove" data-package-remove hidden>{{ __('Remove package') }}</button>
                                </span>
                            </div>
                        @endif

                        <p class="sd-book__status" data-booking-status role="status"></p>

                        @if ($canStartBooking)
                            <button class="sd-book__submit" type="submit" data-booking-submit disabled>
                                {{ __('Continue to booking') }}
                                @include('public.spaces.partials.icon', ['name' => 'arrow-right'])
                            </button>
                            <p class="sd-book__fine">{{ __('You pick the date and time next. Nothing is charged yet.') }}</p>
                        @else
                            <p class="sd-book__fine">{{ __('Bookings are available to organizers.') }}</p>
                        @endif
                    </div>
                </form>
            </aside>
            @endif
        </div>
    </div>

    @if (! $space->catalog_preview && $canStartBooking)
    <div class="sd-mobilebar">
        <p><small>{{ __('from') }}</small> <strong>{{ number_format((float) $space->hourly_rate, 0) }} {{ __('JOD') }}</strong> <small>{{ __('/ hour') }}</small></p>
        <a class="sd-solid-btn" href="#booking">{{ __('Book this space') }}</a>
    </div>
    @endif
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/space-details-page.js') }}?v={{ @filemtime(public_path('js/space-details-page.js')) }}" defer></script>
@endpush
