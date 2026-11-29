@extends('layouts.owner')

@section('title', __('My Spaces'))
@section('hide-layout-heading', '1')

@section('content')
    <x-admin.list-heading title="{{ __('My Spaces') }}" description="Find and manage spaces across your venues."
        :action-url="route('owner.spaces.create')" action-label="{{ __('Add space') }}" />
<div>

        @if (session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <ul role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <x-owner.filter-panel form-id="owner-spaces-filters" :action="route('owner.spaces.index')"
            description="Find spaces by name or venue and filter by status.">
            <div>
                <label for="search">{{ __('Search') }}</label>
                <input id="search" type="search" name="search" placeholder="Search by space or venue name" value="{{ $filters['search'] }}">
            </div>

            <div>
                <label for="status">{{ __('Status') }}</label>
                <select id="status" name="status">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="active" @selected($filters['status'] === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>{{ __('Inactive') }}</option>
                    <option value="maintenance" @selected($filters['status'] === 'maintenance')>Maintenance</option>
                </select>
            </div>

            <div>
                <label for="sort">{{ __('Sort by') }}</label>
                <select id="sort" name="sort">
                    <option value="created_at" @selected($filters['sort'] === 'created_at')>Date added</option>
                    <option value="name" @selected($filters['sort'] === 'name')>{{ __('Name') }}</option>
                    <option value="capacity" @selected($filters['sort'] === 'capacity')>{{ __('Capacity') }}</option>
                    <option value="hourly_rate" @selected($filters['sort'] === 'hourly_rate')>{{ __('Hourly rate') }}</option>
                    <option value="status" @selected($filters['sort'] === 'status')>{{ __('Status') }}</option>
                </select>
            </div>

            <div>
                <label for="direction">Direction</label>
                <select id="direction" name="direction">
                    <option value="asc" @selected($filters['direction'] === 'asc')>{{ __('Ascending') }}</option>
                    <option value="desc" @selected($filters['direction'] === 'desc')>{{ __('Descending') }}</option>
                </select>
            </div>

            <div>
                <label for="per_page">Spaces per page</label>
                <select id="per_page" name="per_page">
                    <option value="5" @selected($filters['per_page'] === '5')>5 spaces</option>
                    <option value="10" @selected($filters['per_page'] === '10')>10 spaces</option>
                    <option value="20" @selected($filters['per_page'] === '20')>20 spaces</option>
                    <option value="50" @selected($filters['per_page'] === '50')>50 spaces</option>
                </select>
            </div>
        </x-owner.filter-panel>

        <div class="admin-list-panel">
        <div class="dashboard-table-wrap" tabindex="0" role="region" aria-label="My Spaces table">
        <table class="dashboard-table cv-table-balanced cv-table-aligned" data-table-kind="owner-spaces-index">
            <colgroup><col style="width: 32%"><col style="width: 22%"><col style="width: 9%"><col style="width: 11%"><col style="width: 11%"><col style="width: 15%"></colgroup>
            <thead>
                <tr>
                    <th>{{ __('Image') }}</th>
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
                    <tr><td colspan="7">{{ __('No spaces match these filters.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
        {{ $spaces->links('components.admin.pagination') }}
    </div>

    </div>

    </div>
@endsection
