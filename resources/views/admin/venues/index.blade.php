@extends('layouts.admin')

@section('title', __('Manage Venues'))
@section('hide-layout-heading', '1')

@push('styles')
<style>
    .venue-status {
        display: inline-block;
        padding: 0.25rem 0.6rem;
        border-radius: 0.5rem;
        font-size: 0.875rem;
        font-weight: 600;
    }

    .venue-status--pending  { background: #EEE4E0; color: #8A1F2C; }
    .venue-status--approved { background: #0E1F38; color: #F7F5F0; }
    .venue-status--rejected { background: #8A1F2C; color: #F7F5F0; }
    .venue-status--inactive { background: rgba(14, 31, 56, .08); color: #0E1F38; }
</style>
@endpush

@section('content')
<x-admin.list-heading title="{{ __('Manage Venues') }}" description="{{ __('Find venues and review pending listings before approving or rejecting them.') }}" />
    <div class="cv-data-list">

    <div>


        <x-admin.table-filters :action="route('admin.venues.index')">
        <div class="cv-field cv-field--search">
            <label for="admin-venues-index-search">{{ __('Search') }}</label>
            <input type="search" placeholder="{{ __('Venue or owner name') }}" id="admin-venues-index-search" name="search"
           value="{{ $search }}" maxlength="100">
        </div>
        <div class="cv-field">
            <label for="admin-venues-index-status">{{ __('Status') }}</label>
            <select id="admin-venues-index-status" name="status">
        <option value="">{{ __('All statuses') }}</option>
        <option value="pending" @selected($status === 'pending')>{{ __('Pending') }}</option>
        <option value="approved" @selected($status === 'approved')>{{ __('Approved') }}</option>
        <option value="rejected" @selected($status === 'rejected')>{{ __('Rejected') }}</option>
        <option value="inactive" @selected($status === 'inactive')>{{ __('Inactive') }}</option>
    </select>
        </div>
    </x-admin.table-filters>


    <div class="admin-list-panel">
        <div class="dashboard-table-wrap" tabindex="0" role="region" aria-label="{{ __('Venues table') }}">
        <table class="dashboard-table cv-admin-list-table" data-table-kind="admin-venues-index">
            <colgroup><col style="width: 34%"><col><col><col><col class="cv-admin-actions-col"></colgroup>
            <thead>
                <tr>
                    <th scope="col">{{ __('Venue') }}</th>
                    <th scope="col">{{ __('Owner') }}</th>
                    <th scope="col">{{ __('Registered on') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                    <th scope="col" class="admin-table-actions">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($venues as $venue)
                    <tr>
                        <td data-label="{{ __('Venue') }}" data-wide><x-admin.table-identity :name="$venue->name" :subtitle="$venue->address" /></td>
                        <td data-label="{{ __('Owner') }}">{{ $venue->owner?->name ?? 'Unknown owner' }}</td>
                        <td data-label="{{ __('Registered on') }}">{{ $venue->created_at?->format('d M Y') ?? '—' }}</td>
                        <td data-label="{{ __('Status') }}">
                            <span class="venue-status venue-status--{{ $venue->status }}">{{ __(ucfirst($venue->status)) }}</span>
                        </td>
                        <td class="admin-table-actions">
                            <a class="admin-table-icon" href="{{ route('admin.venues.show', $venue) }}" aria-label="View {{ $venue->name }}" title="{{ __('View') }}">
                                    <x-admin.table-action-icon name="view" />
                                </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">{{ __('No venues found.') }}</td>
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
