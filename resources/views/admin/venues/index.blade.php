@extends('layouts.admin')

@section('title', 'Manage Venues')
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
<x-admin.list-heading title="Manage Venues" description="Find venues and review pending listings before approving or rejecting them." />
    <div class="cv-data-list">

    <div>


        <x-admin.table-filters :action="route('admin.venues.index')">
        <div class="cv-field cv-field--search">
            <label for="admin-venues-index-search">Search</label>
            <input type="search" placeholder="Venue or owner name" id="admin-venues-index-search" name="search"
           value="{{ $search }}" maxlength="100">
    @error('search')
        <p>{{ $message }}</p>
    @enderror

    <label for="status">{{ __('Status') }}</label>
    <select id="status" name="status">
        <option value="">{{ __('All statuses') }}</option>
        <option value="pending" @selected($status === 'pending')>{{ __('Pending') }}</option>
        <option value="approved" @selected($status === 'approved')>{{ __('Approved') }}</option>
        <option value="rejected" @selected($status === 'rejected')>{{ __('Rejected') }}</option>
        <option value="inactive" @selected($status === 'inactive')>{{ __('Inactive') }}</option>
    </select>
    @error('status')
        <p>{{ $message }}</p>
    @enderror

    <div class="admin-venue-filter-actions">
        <button class="admin-button admin-filter-submit" type="submit">{{ __('Apply filters') }}</button>
        <a class="admin-filter-reset" href="{{ route('admin.venues.index') }}">{{ __('Reset') }}</a>
    </div>
</form>


    <div class="admin-list-panel">
        <div class="dashboard-table-wrap" tabindex="0" role="region" aria-label="Venues table">
        <table class="cv-table-aligned" data-table-kind="admin-venues-index">
            <colgroup><col style="width: 27%"><col style="width: 20%"><col style="width: 18%"><col style="width: 15%"><col style="width: 10%"><col style="width: 10%"></colgroup>
            <thead>
                <tr>
                    <th scope="col">{{ __('Venue') }}</th>
                    <th scope="col">{{ __('Owner') }}</th>
                    <th scope="col">{{ __('Address') }}</th>
                    <th scope="col">Registered on</th>
                    <th scope="col">{{ __('Status') }}</th>
                    <th scope="col" class="admin-table-actions">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($venues as $venue)
                    <tr>
                        <td><x-admin.table-identity :name="$venue->name" /></td>
                        <td>{{ $venue->owner?->name ?? 'Unknown owner' }}</td>
                        <td>{{ $venue->address }}</td>
                        <td>{{ $venue->created_at?->format('d M Y') ?? '—' }}</td>
                        <td>
    <span class="venue-status venue-status--{{ $venue->status }}">
        {{ ucfirst($venue->status) }}
    </span>
</td>
                        <td class="admin-table-actions">
                            <a class="admin-table-icon" href="{{ route('admin.venues.show', $venue) }}" aria-label="View {{ $venue->name }}" title="View">
                                    <x-admin.table-action-icon name="view" />
                                </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">{{ __('No venues found.') }}</td>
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
