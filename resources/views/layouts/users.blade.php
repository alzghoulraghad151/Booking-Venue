<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head>
    @include('partials.site.favicon')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('Find event spaces')) | Convene</title>
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/convene-site.css') }}">
    <link rel="stylesheet" href="{{ asset('css/convene-dar-chrome.css') }}?v={{ filemtime(public_path('css/convene-dar-chrome.css')) }}">
    @stack('styles')
    @if (request()->routeIs('account.personal-details.edit', 'account.favourites.index', 'account.settings'))
        <link rel="stylesheet" href="{{ asset('css/convene-my-bookings-dar.css') }}">
    @endif
    <script src="{{ asset('js/convene-site-navigation.js') }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/convene-toasts.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Alexandria:wght@300;500;700;800&family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&family=Unbounded:wght@200;300;500;700&family=Playfair+Display:ital,wght@0,500;0,600;1,500&family=Amiri:wght@400;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/convene-navy.css') }}?v={{ @filemtime(public_path('css/convene-navy.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/convene-navy-pages.css') }}?v={{ @filemtime(public_path('css/convene-navy-pages.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/convene-overrides.css') }}?v={{ @filemtime(public_path('css/convene-overrides.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/convene-dialog.css') }}?v={{ @filemtime(public_path('css/convene-dialog.css')) }}">
    @include('partials.site.client-translations')
    <script src="{{ asset('js/convene-dialog.js') }}?v={{ @filemtime(public_path('js/convene-dialog.js')) }}"></script>
</head>
<body class="convene-site">
    @php($brandRoute = Route::has('home') ? 'home' : 'spaces.search')

    <a class="site-skip-link" href="#site-content">{{ __('Skip to content') }}</a>

    @section('navbar')
        @include('partials.site.navbar', ['brandUrl' => route($brandRoute)])
    @show

    <main class="site-main" id="site-content" tabindex="-1">
        @yield('content')
    </main>

    @section('footer')
        @include('partials.site.footer', ['brandUrl' => route($brandRoute)])
    @show

    @stack('scripts')
    @include('partials.site.toasts')
</body>
</html>
