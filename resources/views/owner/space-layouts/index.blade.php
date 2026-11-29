@extends('layouts.owner')

@section('title', __('Space Layouts'))
@section('hide-layout-heading', '1')

@section('content')
    <x-admin.list-heading title="{{ __('Space Layouts') }}" description="{{ __('Manage seating arrangements, capacities, and event types.') }}"
        :action-url="route('owner.space-layouts.create')" action-label="{{ __('Add space layout') }}" />
    <div class="cv-data-list">

    <x-admin.table-filters :action="route('owner.space-layouts.index')">
        <div class="cv-field cv-field--search">
            <label for="owner-space-layouts-index-search">{{ __('Layout Name') }}</label>
            <input id="owner-space-layouts-index-search" name="search" type="search" placeholder="{{ __('Layout Name') }}" maxlength="100"
                   value="{{ $search }}">
        </div>
        <div class="cv-field">
            <label for="owner-space-layouts-index-space_id">{{ __('Space') }}</label>
            <select id="owner-space-layouts-index-space_id" name="space_id">
                <option value="">{{ __('All spaces') }}</option>

                @foreach ($spaces as $space)
                    <option value="{{ $space->id }}"
                            @selected((string) $spaceId === (string) $space->id)>
                        {{ $space->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </x-admin.table-filters>

    @error('layout')
        <p role="alert">{{ $message }}</p>
    @enderror

    <div class="admin-list-panel">
        <div class="dashboard-table-wrap" tabindex="0" role="region" aria-label="{{ __('Space Layouts table') }}">
        <table class="dashboard-table cv-table-balanced cv-table-aligned" data-table-kind="owner-space-layouts-index">
            <colgroup><col style="width: 25%"><col style="width: 24%"><col style="width: 10%"><col style="width: 21%"><col style="width: 20%"></colgroup>
        <thead>
            <tr>
                <th scope="col">{{ __('Layout Name') }}</th>
                <th scope="col">{{ __('Space') }}</th>
                <th scope="col">{{ __('Capacity') }}</th>
                <th scope="col">{{ __('Event Types') }}</th>
                <th scope="col" class="admin-table-actions">{{ __('Actions') }}</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($layouts as $layout)
                <tr>
                    <td><x-admin.table-identity :name="$layout->shortName($layout->space->name)" :subtitle="'Layout #'.$layout->id" /></td>
                    <td>{{ $layout->space->name }}</td>
                    <td>{{ $layout->capacity }}</td>
                    <td>{{ $layout->eventTypes->pluck('name')->join(', ') ?: 'No event types' }}</td>
                    <td class="admin-table-actions">
                        <div class="admin-table-action-group">
                            <a class="admin-table-icon" href="{{ route('owner.space-layouts.show', ['id' => $layout->id]) }}" aria-label="{{ __('View') }}" title="{{ __('View') }}"><x-admin.table-action-icon name="view" /></a>
                        <a data-edit-dialog class="admin-table-icon" href="{{ route('owner.space-layouts.edit', ['id' => $layout->id]) }}" aria-label="{{ __('Edit') }}" title="{{ __('Edit') }}"><x-admin.table-action-icon name="edit" /></a>

                        <form data-delete-message="Delete this space layout?" data-delete-action="Delete" data-confirm-title="Delete this layout?" method="POST"
                              action="{{ route('owner.space-layouts.destroy', ['id' => $layout->id]) }}">
                            @csrf
                            @method('DELETE')

                            <button class="admin-button admin-table-icon admin-table-icon--danger" type="submit" aria-label="{{ __('Delete') }}" title="{{ __('Delete') }}"><x-admin.table-action-icon name="delete" /></button>
                        </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">{{ __('No space layouts found.') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
        </div>
        {{ $layouts->onEachSide(1)->links('components.admin.pagination') }}
    </div>

    </div>
@endsection
