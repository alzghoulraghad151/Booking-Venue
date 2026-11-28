@extends('layouts.owner')

@section('title', 'My Spaces')
@section('hide-layout-heading', '1')

@section('content')
    <x-admin.list-heading title="My Spaces" description="Find and manage spaces across your venues."
        :action-url="route('owner.spaces.create')" action-label="Add space" />
    <div class="cv-data-list">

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

        <x-admin.table-filters :action="route('owner.spaces.index')">
        <div class="cv-field cv-field--search">
            <label for="owner-spaces-index-search">Search</label>
            <input type="search" placeholder="Space or venue name" id="owner-spaces-index-search" name="search" value="{{ $filters['search'] }}">
        </div>
        <div class="cv-field">
            <label for="owner-spaces-index-status">Status</label>
            <select id="owner-spaces-index-status" name="status">
                    <option value="">All statuses</option>
                    <option value="active" @selected($filters['status'] === 'active')>Active</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
                    <option value="maintenance" @selected($filters['status'] === 'maintenance')>Maintenance</option>
                </select>
        </div>
    </x-admin.table-filters>

        <div class="admin-list-panel">
        <div class="dashboard-table-wrap" tabindex="0" role="region" aria-label="My Spaces table">
        <table class="dashboard-table cv-table-balanced cv-table-aligned" data-table-kind="owner-spaces-index">
            <colgroup><col style="width: 8%"><col style="width: 22%"><col style="width: 22%"><col style="width: 9%"><col style="width: 12%"><col style="width: 12%"><col style="width: 15%"></colgroup>
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Venue</th>
                    <th>Capacity</th>
                    <th>Hourly rate</th>
                    <th>Status</th>
                    <th scope="col" class="admin-table-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($spaces as $space)
                    @php($image = $space->images->firstWhere('is_primary', true) ?? $space->images->first())
                    <tr id="space-{{ $space->id }}">
                        <td>
                            @if ($image)
                                <img src="{{ $image->image_url }}" alt="{{ $space->name }}" width="100">
                            @else
                                No image
                            @endif
                        </td>
                        <td>{{ $space->name }}</td>
                        <td>{{ $space->venue->name }}</td>
                        <td>{{ $space->capacity }}</td>
                        <td>{{ number_format((float) $space->hourly_rate, 2) }}</td>
                        <td><x-admin.table-status :status="$space->status" /></td>
                        <td class="admin-table-actions">
                        <div class="admin-table-action-group">
                            <a data-edit-dialog class="admin-table-icon" href="{{ route('owner.spaces.edit', $space) }}" aria-label="Edit" title="Edit"><x-admin.table-action-icon name="edit" /></a>
                            <form data-delete-message="Delete this space?" data-delete-action="Delete" action="{{ route('owner.spaces.destroy', $space) }}" method="POST" onsubmit="return confirm('Delete this space?');">
                                @csrf
                                @method('DELETE')
                                <button class="admin-button admin-table-icon admin-table-icon--danger" type="submit" aria-label="Delete" title="Delete"><x-admin.table-action-icon name="delete" /></button>
                            </form>
                        </div>
                    </td>
                    </tr>
                @empty
                    <tr><td colspan="7">No spaces match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
        {{ $spaces->links('components.admin.pagination') }}
    </div>

    </div>

    </div>
@endsection
