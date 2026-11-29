@extends('layouts.owner')

@section('title', __('My Venues'))
@section('hide-layout-heading', '1')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/convene-venues.css') }}?v={{ @filemtime(public_path('css/convene-venues.css')) }}">
@endpush

@section('content')
    <x-admin.list-heading title="{{ __('My Venues') }}" description="{{ __('Manage your venue listings and their availability.') }}"
        :action-url="route('owner.venues.create')" action-label="{{ __('Add venue') }}" />
    <div class="cv-data-list">

<div class="venue-page">
    <x-admin.table-filters :action="route('owner.venues.index')">
        <div class="cv-field cv-field--search">
            <label for="venue-search">{{ __('Venue name') }}</label>
            <input id="venue-search" type="search" name="search" placeholder="{{ __('Venue name') }}" value="{{ $filters['search'] ?? '' }}" maxlength="255">
        </div>
        <div class="cv-field">
            <label for="venue-status">{{ __('Status') }}</label>
            <select id="venue-status" name="status">
                <option value="">{{ __('All statuses') }}</option>
                @foreach (['pending', 'approved', 'rejected', 'inactive'] as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __(ucfirst($status)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="cv-field">
            <label for="venue-sort">{{ __('Date added') }}</label>
            <select id="venue-sort" name="sort">
                <option value="">{{ __('Newest first') }}</option>
                <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>{{ __('Oldest first') }}</option>
            </select>
        </div>
    </x-admin.table-filters>

        @if (session('success'))
    <p role="status">{{ __(session('success')) }}</p>
@endif

<div class="admin-list-panel">
        <div class="dashboard-table-wrap" tabindex="0" role="region" aria-label="{{ __('My Venues table') }}">
        <table class="dashboard-table cv-table-aligned" data-table-kind="owner-venues-index">
            <colgroup><col style="width: 35%"><col style="width: 35%"><col style="width: 15%"><col style="width: 15%"></colgroup>
    <thead>
        <tr>
            <th scope="col">{{ __('Venue') }}</th>
            <th scope="col">{{ __('Address') }}</th>
            <th scope="col">{{ __('Status') }}</th>
            <th scope="col" class="admin-table-actions">{{ __('Actions') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($venues as $venue)
            <tr>
                <th scope="row"><x-admin.table-identity :name="$venue->name" /></th>
                <td>{{ $venue->address }}</td>
                <td><span class="venue-status venue-status--{{ $venue->status }}">{{ __(ucfirst($venue->status)) }}</span></td>
                <td class="admin-table-actions">
                        <div class="admin-table-action-group">
                            <a class="admin-table-icon" href="{{ route('owner.venues.show', $venue) }}" aria-label="{{ __('View') }}" title="{{ __('View') }}"><x-admin.table-action-icon name="view" /></a>
                    <a data-edit-dialog class="admin-table-icon" href="{{ route('owner.venues.edit', $venue) }}" aria-label="{{ __('Edit') }}" title="{{ __('Edit') }}"><x-admin.table-action-icon name="edit" /></a>
                        </div>
                    </td>
            </tr>
        @empty
            <tr>
                <td colspan="4">{{ __('No venues match these filters.') }}</td>
            </tr>
        @endforelse
    </tbody>
</table>
        </div>
        {{ $venues->links('components.admin.pagination') }}
    </div>

        
    </div>

    </div>
@endsection
