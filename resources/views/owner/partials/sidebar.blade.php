<aside class="admin-sidebar admin-sidebar--management admin-sidebar--owner">
    <div class="admin-brand">
        <a href="{{ route('owner.dashboard') }}">
            <span class="dar-sidebar-wordmark">@include('partials.site.logo-mark')<span class="nv-word">CON<b>VENE</b></span></span>
            <span class="dar-sidebar-role">{{ __('Venue Partner') }}</span>
        </a>
    </div>

    <nav class="admin-navigation" aria-label="{{ __('Owner workspace') }}">
        <div class="admin-nav-group">
            <h2>{{ __('Management') }}</h2>
            <x-admin.nav-item label="{{ __('Dashboard') }}" route-name="owner.dashboard" active-pattern="owner.dashboard" />
            <x-admin.nav-item label="{{ __('My Venues') }}" route-name="owner.venues.index" active-pattern="owner.venues.*" />
            <x-admin.nav-item label="{{ __('My Spaces') }}" route-name="owner.spaces.index" active-pattern="owner.spaces.*" />
            <x-admin.nav-item label="{{ __('Space Layouts') }}" route-name="owner.space-layouts.index" active-pattern="owner.space-layouts.*" />
            <x-admin.nav-item label="{{ __('Packages') }}" route-name="owner.packages.index" active-pattern="owner.packages.*" />
            <x-admin.nav-item label="{{ __('Bookings') }}" route-name="owner.bookings.index" active-pattern="owner.bookings.*" />
            <x-admin.nav-item label="{{ __('Calendar') }}" route-name="owner.calendar.index" active-pattern="owner.calendar.*" />
        </div>
    </nav>
    <div class="admin-sidebar-account">
        <nav class="admin-nav-group" aria-label="{{ __('Account') }}">
            <h2>{{ __('Account') }}</h2>
            <x-admin.nav-item label="{{ __('Profile') }}" route-name="owner.profile.edit" active-pattern="owner.profile.*" />
        </nav>

        @include('partials.site.locale-switch', ['localeSwitchClass' => 'admin-nav-item'])
        <form class="admin-sidebar-logout" method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button class="admin-nav-item" type="submit">
                <x-admin.management-nav-icon name="logout" />
                {{ __('Logout') }}
            </button>
        </form>
    </div>
</aside>
