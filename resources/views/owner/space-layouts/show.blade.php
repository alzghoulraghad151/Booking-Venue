@extends('layouts.owner')

@section('title', $layout->name)
@section('hide-layout-heading', '1')

@section('content')
    <div class="admin-record owner-record cv-detail-page">
        <header class="admin-record-header">
            <x-admin.title-row>
                <h1>{{ $layout->name }}</h1>
            </x-admin.title-row>
            <a class="admin-button admin-button--outline" href="{{ route('owner.space-layouts.index') }}">{{ __('Back to Space Layouts') }}</a>
        </header>

        <section class="dashboard-panel" aria-label="{{ __('Layout details') }}">
            <dl class="cv-detail-facts">
                <div>
                    <dt>{{ __('Space') }}</dt>
                    <dd>{{ $layout->space->name }}</dd>
                </div>
                <div>
                    <dt>{{ __('Capacity') }}</dt>
                    <dd>{{ number_format($layout->capacity) }} {{ Str::plural('guest', $layout->capacity) }}</dd>
                </div>
                <div>
                    <dt>{{ __('Event Types') }}</dt>
                    <dd>{{ $layout->eventTypes->pluck('name')->join(', ') ?: 'No event types' }}</dd>
                </div>
            </dl>
        </section>
    </div>
@endsection
