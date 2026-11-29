<section class="dashboard-panel dashboard-quick-actions" aria-labelledby="quick-actions-title">
    <h2 id="quick-actions-title">{{ __('Quick Actions') }}</h2>
    <p class="admin-description">{{ __('Jump straight to booking requests, pending venues, or platform accounts.') }}</p>
    <ul>
        @if (Route::has('admin.bookings.index'))
            <li>
                <a href="{{ route('admin.bookings.index') }}">
                    <strong>{{ __('Manage Bookings') }}</strong>
                    <span>{{ __('Review requests and booking statuses') }}</span>
                </a>
            </li>
        @endif
        @if (Route::has('admin.venues.index'))
            <li>
                <a href="{{ route('admin.venues.index', ['status' => 'pending']) }}">
                    <strong>{{ __('Review Venues') }}</strong>
                    <span>{{ __('Open venues awaiting approval') }}</span>
                </a>
            </li>
        @endif
        @if (Route::has('admin.users.index'))
            <li>
                <a href="{{ route('admin.users.index') }}">
                    <strong>{{ __('Manage Users') }}</strong>
                    <span>{{ __('Find and review platform accounts') }}</span>
                </a>
            </li>
        @endif
    </ul>
</section>
