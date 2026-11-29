@extends('layouts.users')

{{-- Sign in / Sign up B: centred, minimal, white page, no photo. Shared frame for the four auth views
     in this folder. The originals in resources/views/auth/ have someone else's uncommitted edits,
     so the auth controllers render these instead. --}}

@section('navbar', '')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-auth-navy.css') }}?v={{ @filemtime(public_path('css/convene-auth-navy.css')) }}">
@endpush

@section('content')
<div class="nau" data-auth>
    <div class="nau-header">
        <a class="nau-brand" href="{{ route(Route::has('home') ? 'home' : 'spaces.search') }}" aria-label="{{ __('Convene home') }}"><i class="nv-mark" aria-hidden="true"></i><span>CON<b>VENE</b></span></a>
        @include('partials.site.locale-switch')
    </div>
    <div class="nau-col">
        @yield('auth-body')
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/vendor/lucide.min.js') }}"></script>
    <script src="{{ asset('js/convene-auth-navy.js') }}?v={{ @filemtime(public_path('js/convene-auth-navy.js')) }}" defer></script>
@endpush
