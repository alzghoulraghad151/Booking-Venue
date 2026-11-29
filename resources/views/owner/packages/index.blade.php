@extends('layouts.owner')

@section('title', __('Packages'))
@section('hide-layout-heading', '1')

@section('content')
    <x-admin.list-heading title="{{ __('Packages') }}" description="{{ __('Manage prices, services, and availability for your packages.') }}"
        :action-url="route('owner.packages.create')" action-label="{{ __('Add package') }}" />
    <div class="cv-data-list">


    <x-admin.table-filters :action="route('owner.packages.index')">
        <div class="cv-field cv-field--search">
            <label for="owner-packages-index-search">{{ __('Search') }}</label>
            <input type="search" placeholder="{{ __('Package name') }}" id="owner-packages-index-search" name="search"
                   value="{{ $search }}" maxlength="255">
        </div>
        <div class="cv-field">
            <label for="owner-packages-index-status">{{ __('Status') }}</label>
            <select id="owner-packages-index-status" name="status">
                <option value="">{{ __('All statuses') }}</option>
                <option value="active" @selected($status === 'active')>{{ __('Active') }}</option>
                <option value="inactive" @selected($status === 'inactive')>{{ __('Inactive') }}</option>
            </select>
        </div>
    </x-admin.table-filters>

    @error('package')
        <p role="alert">{{ $message }}</p>
    @enderror

    <div class="admin-list-panel">
        <div class="dashboard-table-wrap" tabindex="0" role="region" aria-label="{{ __('Packages table') }}">
        <table class="dashboard-table cv-table-balanced cv-table-aligned" data-table-kind="owner-packages-index">
            <colgroup><col style="width: 23%"><col style="width: 10%"><col style="width: 10%"><col style="width: 20%"><col style="width: 13%"><col style="width: 24%"></colgroup>
        <thead>
            <tr>
                <th scope="col">{{ __('Package Name') }}</th>
                <th scope="col">{{ __('Price') }}</th>
                <th scope="col">{{ __('Duration') }}</th>
                <th scope="col">{{ __('Event Types') }}</th>
                <th scope="col">{{ __('Status') }}</th>
                <th scope="col" class="admin-table-actions">{{ __('Actions') }}</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($packages as $package)
                <tr>
                    <td><x-admin.table-identity :name="$package->name" /></td>
                    <td>{{ $package->price }} {{ __('JOD') }}</td>
                    <td>{{ $package->duration_minutes }} {{ __('min') }}</td>
                    <td>{{ $package->eventTypes->pluck('name')->join(', ') ?: 'No event types' }}</td>
                    <td><x-admin.table-status :status="$package->is_active ? 'active' : 'inactive'" /></td>
                    <td class="admin-table-actions">
                        <div class="admin-table-action-group">
                            <a class="admin-table-icon" href="{{ route('owner.packages.show', ['id' => $package->id]) }}" aria-label="{{ __('View') }}" title="{{ __('View') }}"><x-admin.table-action-icon name="view" /></a>
                        <a data-edit-dialog class="admin-table-icon" href="{{ route('owner.packages.edit', ['id' => $package->id]) }}" aria-label="{{ __('Edit') }}" title="{{ __('Edit') }}"><x-admin.table-action-icon name="edit" /></a>

                        <form method="POST"
                              action="{{ route('owner.packages.status.update', ['id' => $package->id]) }}">
                            @csrf
                            @method('PATCH')

                            <button class="admin-button admin-table-icon" type="submit" name="is_active" value="{{ $package->is_active ? 0 : 1 }}" aria-label="{{ $package->is_active ? 'Deactivate' : 'Activate' }}" title="{{ $package->is_active ? 'Deactivate' : 'Activate' }}"><x-admin.table-action-icon :name="$package->is_active ? 'suspend' : 'activate'" /></button>
                        </form>

                        <form data-delete-message="Delete this package?" data-delete-action="Delete" method="POST"
                              action="{{ route('owner.packages.destroy', ['id' => $package->id]) }}"
                              data-confirm-title="Delete this package?" data-confirm="{{ __('Organizers will no longer be able to choose it. This can\'t be undone.') }}" data-confirm-button="Delete package">
                            @csrf
                            @method('DELETE')

                            <button class="admin-button admin-table-icon admin-table-icon--danger" type="submit" aria-label="{{ __('Delete') }}" title="{{ __('Delete') }}"><x-admin.table-action-icon name="delete" /></button>
                        </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        {{ $search !== '' || $status !== '' ? 'No packages match your filters.' : 'No packages yet.' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
        </div>
        {{ $packages->onEachSide(1)->links('components.admin.pagination') }}
    </div>

    </div>
@endsection