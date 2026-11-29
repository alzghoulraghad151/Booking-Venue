<aside class="admin-sidebar admin-sidebar--management admin-sidebar--admin">
    <div class="admin-brand">
        <a href="{{ route(Route::has('admin.dashboard') ? 'admin.dashboard' : 'admin.users.index') }}">
            <span class="dar-sidebar-wordmark">@include('partials.site.logo-mark')<span class="nv-word">CON<b>VENE</b></span></span>
            <span class="dar-sidebar-role">{{ __('Administration') }}</span>
        </a>
    </div>

    <nav id="admin-navigation" class="admin-navigation" aria-label="{{ __('Administration') }}">
        <div class="admin-nav-group">
            <h2>{{ __('Management') }}</h2>
            <x-admin.nav-item label="{{ __('Dashboard') }}" route-name="admin.dashboard" active-pattern="admin.dashboard" />
            <x-admin.nav-item label="{{ __('Venues') }}" route-name="admin.venues.index" active-pattern="admin.venues.*" />
            <x-admin.nav-item label="{{ __('Bookings') }}" route-name="admin.bookings.index" active-pattern="admin.bookings.*" />
            <x-admin.nav-item label="{{ __('Users') }}" route-name="admin.users.index" active-pattern="admin.users.*" />
            @if (\Illuminate\Support\Facades\Route::has('admin.event-types.index'))
                <x-admin.nav-item label="{{ __('Event Types') }}" route-name="admin.event-types.index" active-pattern="admin.event-types.*" />
            @endif
            <x-admin.nav-item label="{{ __('Reviews') }}" route-name="admin.reviews.index" active-pattern="admin.reviews.*" />
        </div>
    </nav>

    <div class="admin-sidebar-account">
        <nav aria-label="{{ __('Account') }}">
            <x-admin.nav-item label="{{ __('My profile') }}" route-name="admin.profile.edit" active-pattern="admin.profile.*" />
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
