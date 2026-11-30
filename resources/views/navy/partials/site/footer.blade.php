{{-- Footer B (navy business footer). Overrides partials/site/footer.blade.php through the
     view location added in AppServiceProvider, because that file has someone else's
     uncommitted edits. Shown on every page that uses layouts/users (not the admin panel). --}}
@php
    // Cities that actually have bookable venues, for the "Explore" column.
    $footerCities = cache()->remember('convene.footer.cities', 600, fn () => \App\Models\Venue::query()
        ->where('status', 'approved')
        ->where('is_active_by_owner', true)
        ->whereNotNull('address')->where('address', '!=', '')
        ->whereHas('spaces', fn ($q) => $q->where('status', 'active'))
        ->distinct()->orderBy('address')->pluck('address')->take(8)->all());
    $contact = config('convene.contact', []);
    $user = auth()->user();
    $isOwner = $user?->role === 'venue_owner';
    $listVenueUrl = $isOwner && Route::has('owner.venues.create') ? route('owner.venues.create') : null;
@endphp
<link rel="stylesheet" href="{{ asset('css/convene-footer-navy.css') }}?v={{ @filemtime(public_path('css/convene-footer-navy.css')) }}">
<footer class="nft" aria-labelledby="nft-title">
    <div class="nft-wrap">
        <div class="nft-cta">
            <h2 id="nft-title">{{ __('Ready to plan your next company event?') }}</h2>
            <div class="nft-cta__actions">
                <a class="nft-btn nft-btn--red" href="{{ route('spaces.search') }}">{{ __('Explore spaces') }}</a>
                @if ($listVenueUrl)
                    <a class="nft-btn nft-btn--outline" href="{{ $listVenueUrl }}">{{ __('List your venue') }}</a>
                @endif
            </div>
        </div>

        <div class="nft-cols">
            <section class="nft-col nft-col--brand" aria-label="Convene">
                <a class="nft-brand" href="{{ $brandUrl ?? url('/') }}" aria-label="{{ __('Convene home') }}"><i class="nv-mark" aria-hidden="true"></i><span>CON<b>VENE</b></span></a>
                <p>{{ __('Business venues across Jordan: conference halls, workshop rooms and event spaces, booked in minutes.') }}</p>
            </section>

            <nav class="nft-col nft-col--explore" aria-labelledby="nft-explore">
                <h3 id="nft-explore">{{ __('Explore') }}</h3>
                <ul>
                    @foreach ($footerCities as $city)
                        <li><a href="{{ route('spaces.search', ['address' => $city]) }}">{{ __($city) }}</a></li>
                    @endforeach
                    <li><a href="{{ route('spaces.search') }}">{{ __('All cities') }}</a></li>
                </ul>
            </nav>

            @if ($user === null || $isOwner)
                <nav class="nft-col" aria-labelledby="nft-venues">
                    <h3 id="nft-venues">{{ __('For venues') }}</h3>
                    <ul>
                        @if ($listVenueUrl)
                            <li><a href="{{ $listVenueUrl }}">{{ __('List your venue') }}</a></li>
                        @endif
                        @if (Route::has('owner.dashboard'))
                            <li><a href="{{ route('owner.dashboard') }}">{{ __('Owner dashboard') }}</a></li>
                        @endif
                        @guest
                            @if (Route::has('login'))
                                <li><a href="{{ route('login') }}">{{ __('Sign in') }}</a></li>
                            @endif
                        @endguest
                    </ul>
                </nav>
            @endif

            <section class="nft-col" aria-labelledby="nft-contact">
                <h3 id="nft-contact">{{ __('Contact') }}</h3>
                <ul class="nft-contact">
                    @if (! empty($contact['email']))
                        <li><i data-lucide="mail" aria-hidden="true"></i><a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></li>
                    @endif
                    @if (! empty($contact['phone']))
                        <li><i data-lucide="phone" aria-hidden="true"></i><a href="tel:{{ preg_replace('/[^+0-9]/', '', $contact['phone']) }}" dir="ltr">{{ $contact['phone'] }}</a></li>
                    @endif
                    @if (! empty($contact['address']))
                        <li><i data-lucide="map-pin" aria-hidden="true"></i><span>{{ __($contact['address']) }}</span></li>
                    @endif
                </ul>
            </section>
        </div>

        <div class="nft-bottom">
            <p>© {{ now()->year }} Convene. {{ __('All rights reserved.') }}</p>
            @if (Route::has('privacy') || Route::has('terms'))
                <p class="nft-legal">
                    @if (Route::has('privacy'))<a href="{{ route('privacy') }}">{{ __('Privacy') }}</a>@endif
                    @if (Route::has('terms'))<a href="{{ route('terms') }}">{{ __('Terms') }}</a>@endif
                </p>
            @endif
        </div>
    </div>
</footer>
<script>
    // Footer icons come from the local Lucide file; load it only if the page has not already.
    (function () {
        var draw = function () { window.lucide && window.lucide.createIcons({ attrs: { 'stroke-width': 1.8 } }); };
        if (window.lucide) { draw(); return; }
        var s = document.createElement('script');
        s.src = @json(asset('js/vendor/lucide.min.js'));
        s.onload = draw;
        document.body.appendChild(s);
    })();
</script>
