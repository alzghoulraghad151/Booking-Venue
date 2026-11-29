@extends('layouts.users')

@section('title', __('Favourites'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/favourites.css') }}">
    <link rel="stylesheet" href="{{ asset('css/convene-pagination.css') }}">
@endpush

@section('content')
    <div class="favourites-page" data-favourites-page>
        <div class="favourites-page__content">
            <header class="favourites-page__heading">
                <div>
                    <h1>{{ __('Favourites') }}</h1>
                    <p>{{ __('Your saved spaces.') }}</p>
                </div>
                <a class="favourites-button" href="{{ route('spaces.search') }}">{{ __('Explore spaces') }}</a>
            </header>

            @if (session('favourite_status'))
                <p class="favourites-status" role="status">{{ __(session('favourite_status')) }}</p>
            @endif

            @if ($spaces->isNotEmpty())
                <div class="favourites-list">
                    @foreach ($spaces as $space)
                        <article class="favourite-card">
                            <div class="favourite-card__media">
                                @if ($image = $space->images->first())
                                    <img src="{{ $image->image_url }}" alt="{{ $space->name }}" loading="lazy">
                                @else
                                    <span>{{ __('No photo available') }}</span>
                                @endif

                                <button class="favourite-card__remove" type="button" hidden
                                        data-favourite-remove
                                        data-space-name="{{ $space->name }}"
                                        data-remove-url="{{ route('account.favourites.destroy', ['space' => $space->id]) }}"
                                        aria-label="Remove {{ $space->name }} from favourites"
                                        aria-haspopup="dialog">
                                    <span aria-hidden="true">♥</span>
                                </button>
                            </div>
                            <div class="favourite-card__body">
                                <h2>{{ $space->name }}</h2>
                                <p class="favourite-card__venue">{{ $space->venue->name }} · {{ __($space->venue->address) }}</p>
                                <div class="favourite-card__meta">
                                    <span>{{ __('Up to') }} {{ $space->capacity }} {{ __($space->capacity == 1 ? 'guest' : 'guests') }}</span>
                                    @if ($space->catalog_preview)
                                        <strong>{{ __('Viewing only') }}</strong>
                                    @elseif ($space->hourly_rate !== null)
                                        <strong>{{ number_format((float) $space->hourly_rate, 2) }} JOD / hour</strong>
                                    @endif
                                </div>
                                <a class="favourites-button" href="{{ route('spaces.show', $space) }}">{{ __('View details') }}</a>
                            </div>
                        </article>
                    @endforeach
                </div>

                @include('partials.site.pagination', ['paginator' => $spaces, 'label' => 'Favourite spaces pages'])

                <dialog class="favourites-dialog" data-favourite-dialog
                        aria-labelledby="favourites-dialog-title" aria-describedby="favourites-dialog-description">
                    <span class="favourites-dialog__heart" aria-hidden="true">♥</span>
                    <h2 id="favourites-dialog-title">{{ __('Remove from favourites?') }}</h2>
                    <p id="favourites-dialog-description">
                        Are you sure you want to remove <strong data-favourite-name></strong> from your favourites?
                    </p>
                    <form method="POST" data-favourite-form>
                        @csrf
                        @method('DELETE')
                        <button type="button" class="favourites-button favourites-button--outline"
                                data-favourite-cancel autofocus>{{ __('Cancel') }}</button>
                        <button type="submit" class="favourites-button favourites-button--remove" disabled>{{ __('Remove') }}</button>
                    </form>
                </dialog>
            @else
                <div class="favourites-empty">
                    <span aria-hidden="true">♡</span>
                    <h2>{{ __('No saved spaces yet') }}</h2>
                    <p>{{ __('Use the heart on a space to save it here.') }}</p>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/favourites.js') }}" defer></script>
@endpush
