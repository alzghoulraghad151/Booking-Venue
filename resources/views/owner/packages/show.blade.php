@extends('layouts.owner')

@section('title', $package->name)
@section('hide-layout-heading', '1')

@section('content')
    <div class="admin-record owner-record cv-detail-page">
        <header class="admin-record-header">
            <x-admin.title-row>
                <h1>{{ $package->name }}</h1>
            </x-admin.title-row>
            <a class="admin-button admin-button--outline" href="{{ route('owner.packages.index') }}">{{ __('Back to Packages') }}</a>
        </header>

        <section class="dashboard-panel" aria-label="{{ __('Package details') }}">
            @if (filled($package->description))
                <p>{{ $package->description }}</p>
            @endif
            <dl class="cv-detail-facts">
                <div>
                    <dt>{{ __('Price') }}</dt>
                    <dd>{{ $package->price }} {{ __('JOD') }}</dd>
                </div>
                <div>
                    <dt>{{ __('Duration') }}</dt>
                    <dd>{{ $package->duration_minutes }} {{ Str::plural('minute', $package->duration_minutes) }}</dd>
                </div>
                <div>
                    <dt>{{ __('Guests') }}</dt>
                    <dd>{{ $package->min_guests }}–{{ $package->max_guests }}</dd>
                </div>
                <div>
                    <dt>{{ __('Status') }}</dt>
                    <dd><x-admin.table-status :status="$package->is_active ? 'active' : 'inactive'" /></dd>
                </div>
            </dl>
        </section>

        <div class="cv-detail-panels">
            <section class="dashboard-panel" aria-labelledby="package-spaces">
                <h2 id="package-spaces">{{ __('Eligible Spaces') }}</h2>
                <ul class="cv-detail-list">
                    @forelse ($package->items->whereNotNull('space_id') as $item)
                        <li>{{ $item->space?->name ?? $item->name }}</li>
                    @empty
                        <li class="cv-detail-empty">{{ __('No eligible spaces.') }}</li>
                    @endforelse
                </ul>
            </section>

            <section class="dashboard-panel" aria-labelledby="package-services">
                <h2 id="package-services">{{ __('Included Services') }}</h2>
                <ul class="cv-detail-list">
                    @forelse ($package->items->whereNull('space_id') as $service)
                        <li>{{ $service->name }}</li>
                    @empty
                        <li class="cv-detail-empty">{{ __('No services included.') }}</li>
                    @endforelse
                </ul>
            </section>

            <section class="dashboard-panel" aria-labelledby="package-event-types">
                <h2 id="package-event-types">{{ __('Event Types') }}</h2>
                <ul class="cv-detail-list">
                    @forelse ($package->eventTypes as $eventType)
                        <li>{{ __($eventType->name) }}</li>
                    @empty
                        <li class="cv-detail-empty">{{ __('No event types selected.') }}</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endsection
