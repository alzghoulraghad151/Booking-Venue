@extends('layouts.owner')

@section('title', __('My Spaces'))
@section('hide-layout-heading', '1')

@section('content')
    <x-admin.list-heading title="{{ __('My Spaces') }}" description="{{ __('Find and manage spaces across your venues.') }}"
        :action-url="route('owner.spaces.create')" action-label="{{ __('Add space') }}" />
    <div class="cv-data-list">

        @if (session('success'))
            <p role="status">{{ __(session('success')) }}</p>
        @endif
        @if ($errors->any())
            <ul role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <x-admin.table-filters :action="route('owner.spaces.index')">
            @if (isset($filters['space']))
                <input type="hidden" name="space" value="{{ $filters['space'] }}">
            @endif
            <div class="cv-field cv-field--search">
                <label for="search">{{ __('Search') }}</label>
                <input id="search" type="search" name="search" placeholder="{{ __('Space or venue name') }}" value="{{ $filters['search'] }}" maxlength="100">
            </div>

            <div class="cv-field">
                <label for="status">{{ __('Status') }}</label>
                <select id="status" name="status">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="active" @selected($filters['status'] === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>{{ __('Inactive') }}</option>
                    <option value="maintenance" @selected($filters['status'] === 'maintenance')>{{ __('Maintenance') }}</option>
                </select>
            </div>

            <div class="cv-field">
                <label for="sort">{{ __('Sort by') }}</label>
                <select id="sort" name="sort">
                    <option value="">{{ __('Date added') }}</option>
                    <option value="name" @selected($filters['sort'] === 'name')>{{ __('Name') }}</option>
                    <option value="capacity" @selected($filters['sort'] === 'capacity')>{{ __('Capacity') }}</option>
                    <option value="hourly_rate" @selected($filters['sort'] === 'hourly_rate')>{{ __('Hourly rate') }}</option>
                    <option value="status" @selected($filters['sort'] === 'status')>{{ __('Status') }}</option>
                </select>
            </div>

            <div class="cv-field">
                <label for="direction">{{ __('Direction') }}</label>
                <select id="direction" name="direction">
                    <option value="">{{ __('Descending') }}</option>
                    <option value="asc" @selected($filters['direction'] === 'asc')>{{ __('Ascending') }}</option>
                </select>
            </div>

        </x-admin.table-filters>

        <div class="admin-list-panel">
        <div class="dashboard-table-wrap" tabindex="0" role="region" aria-label="{{ __('My Spaces table') }}">
        <table class="dashboard-table cv-table-balanced cv-table-aligned" data-table-kind="owner-spaces-index">
            <colgroup><col style="width: 32%"><col style="width: 22%"><col style="width: 9%"><col style="width: 11%"><col style="width: 11%"><col style="width: 15%"></colgroup>
            <thead>
                <tr>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Venue') }}</th>
                    <th>{{ __('Capacity') }}</th>
                    <th>{{ __('Hourly rate') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th scope="col" class="admin-table-actions">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($spaces as $space)
                    @php($image = $space->images->firstWhere('is_primary', true) ?? $space->images->first())
                    <tr id="space-{{ $space->id }}">
                        <td>
                            <span class="cv-identity">
                                @if ($image)
                                    <img class="cv-owner-space-photo" src="{{ $image->image_url }}" alt="" width="36" height="36" loading="lazy">
                                @else
                                    <span class="cv-identity-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($space->name, 0, 1)) }}</span>
                                @endif
                                <span class="cv-identity-copy"><span class="cv-identity-name">{{ $space->name }}</span></span>
                            </span>
                        </td>
                        <td>{{ $space->venue->name }}</td>
                        <td>{{ $space->capacity }}</td>
                        <td>{{ number_format((float) $space->hourly_rate, 2) }}</td>
                        <td><x-admin.table-status :status="$space->status" /></td>
                        <td class="admin-table-actions">
                        <div class="admin-table-action-group">
                            <a data-edit-dialog class="admin-table-icon" href="{{ route('owner.spaces.edit', $space) }}" aria-label="{{ __('Edit') }}" title="{{ __('Edit') }}"><x-admin.table-action-icon name="edit" /></a>
                            <form data-delete-message="Delete this space?" data-delete-action="Delete" action="{{ route('owner.spaces.destroy', $space) }}" method="POST" data-confirm-title="Delete this space?">
                                @csrf
                                @method('DELETE')
                                <button class="admin-button admin-table-icon admin-table-icon--danger" type="submit" aria-label="{{ __('Delete') }}" title="{{ __('Delete') }}"><x-admin.table-action-icon name="delete" /></button>
                            </form>
                        </div>
                    </td>
                    </tr>
                @empty
                    <tr><td colspan="6">{{ __('No spaces match these filters.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
        {{ $spaces->links('components.admin.pagination') }}
    </div>

    </div>
@endsection
