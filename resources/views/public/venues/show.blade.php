@extends('layouts.users')

@section('title', $venue->name)

@section('content')
    <div class="site-container site-page nvp-venue">
        <header>
            <h1>{{ $venue->name }}</h1>
            <p>
                @if (filled($venue->street_address))
                    {{ __($venue->street_address) }}{{ app()->isLocale('ar') ? '،' : ',' }}
                @endif
                {{ __($venue->address) }}
            </p>
            @if ($venue->hasCoordinates())
                <p>
                    <a href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($venue->latitude.','.$venue->longitude) }}"
                       target="_blank" rel="noopener">{{ __('Open in Google Maps') }}</a>
                </p>
            @endif
            @if (filled($venue->description))
                <p>{{ $venue->description }}</p>
            @endif
        </header>

        @if ($venue->images->isNotEmpty())
            <section class="nvp-panel" aria-labelledby="public-venue-gallery">
                <h2 id="public-venue-gallery">{{ __('Venue Gallery') }}</h2>
                <div class="nvp-venue-photos">
                    @foreach ($venue->images as $image)
                        <img src="{{ $image->image_url }}" alt="{{ $venue->name }} · {{ __('Photo :number', ['number' => $loop->iteration]) }}" loading="lazy">
                    @endforeach
                </div>
            </section>
        @endif

        <section class="nvp-venue-spaces" aria-labelledby="public-venue-spaces">
            <h2 id="public-venue-spaces">{{ __('Spaces') }}</h2>
            @forelse ($venue->spaces as $space)
                <article class="nvp-panel nvp-venue-space">
                    <h3><a href="{{ route('spaces.show', $space) }}">{{ $space->name }}</a></h3>

                    <div class="nvp-venue-photos">
                        @foreach ($space->images as $image)
                            @if (Str::startsWith($image->image_url, 'https://'))
                                <img src="{{ $image->image_url }}" alt="{{ $space->name }} · Photo {{ $loop->iteration }}" loading="lazy">
                            @endif
                        @endforeach
                    </div>

                    @if ($space->description)
                        <p>{{ $space->description }}</p>
                    @endif

                    <dl class="nvp-venue-facts">
                        @if (! $space->catalog_preview || $space->capacity > 0)
                            <div>
                                <dt>{{ __('Capacity') }}</dt>
                                <dd>{{ number_format($space->capacity) }} {{ __(Str::plural('guest', $space->capacity)) }}</dd>
                            </div>
                        @endif
                        @if ($space->catalog_preview)
                            <div>
                                <dt>{{ __('Availability') }}</dt>
                                <dd>{{ __('Viewing only') }}</dd>
                            </div>
                        @elseif ($space->hourly_rate !== null)
                            <div>
                                <dt>{{ __('Hourly rate') }}</dt>
                                <dd>{{ $space->hourly_rate }} {{ __('JOD') }}</dd>
                            </div>
                        @endif
                    </dl>

                    <h4>{{ __('Space Layouts') }}</h4>
                    <ul class="nvp-venue-layouts">
                        @forelse ($space->spaceLayouts as $layout)
                            <li>
                                <strong>{{ $layout->name }}</strong>
                                <span>{{ number_format($layout->capacity) }} {{ __(Str::plural('guest', $layout->capacity)) }}</span>
                                @if ($layout->eventTypes->isNotEmpty())
                                    <span>{{ $layout->eventTypes->pluck('name')->map(fn ($name) => __($name))->join(app()->isLocale('ar') ? '، ' : ', ') }}</span>
                                @endif
                            </li>
                        @empty
                            <li>{{ __('No layouts available for this space.') }}</li>
                        @endforelse
                    </ul>
                </article>
            @empty
                <p>{{ __('No spaces are currently available at this venue.') }}</p>
            @endforelse
        </section>
    </div>
@endsection
