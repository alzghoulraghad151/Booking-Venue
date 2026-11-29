@extends('layouts.admin')

@section('title', __('Event Types'))

@section('hide-layout-heading', '1')

@section('content')
    <x-admin.list-heading title="{{ __('Event Types') }}" description="Find, add, or update the event types available for bookings." :action-url="route('admin.event-types.create')" action-label="Add event type" />
    <x-admin.list-heading title="Event Types" description="Find, add, or update the event types available for bookings." :action-url="route('admin.event-types.create')" action-label="Add event type" />
    <div class="cv-data-list">


    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    @error('delete')
        <p role="alert" class="event-types-error">{{ $message }}</p>
    @enderror

    <form action="{{ route('admin.event-types.index') }}" method="GET">
        <label for="event-type-search">{{ __('Search by name') }}</label>
        <input id="event-type-search" name="search" value="{{ $search }}" maxlength="100">
        <button class="admin-button admin-button--outline" type="submit">{{ __('Search') }}</button>
        @if ($search !== '')
            <a class="admin-button admin-button--text" href="{{ route('admin.event-types.index') }}">{{ __('Clear') }}</a>
        @endif
    </form>
    <x-admin.table-filters :action="route('admin.event-types.index')">
        <div class="cv-field cv-field--search">
            <label for="admin-event-types-index-search">Search</label>
            <input type="search" placeholder="Event type name" id="admin-event-types-index-search" name="search" value="{{ $search }}" maxlength="100">
        </div>
    </x-admin.table-filters>

    <section class="dashboard-panel" aria-label="Manage event types">
        <div class="dashboard-table-wrap" tabindex="0" role="region" aria-label="Event types table">
            <table class="dashboard-table cv-admin-list-table cv-admin-list-table--simple" data-table-kind="admin-event-types-index">
                <colgroup><col><col class="cv-admin-actions-col cv-admin-actions-col--two"></colgroup>
                <thead>
                    <tr>
                        <th scope="col">{{ __('Name') }}</th>
                        <th scope="col" class="admin-table-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($eventTypes as $eventType)
                        <tr>
                            <th scope="row"><x-admin.table-identity :name="$eventType->name" /></th>
                            <td class="admin-table-actions">
                                <div class="admin-table-action-group">
                                    <a data-edit-dialog class="admin-table-icon" href="{{ route('admin.event-types.edit', $eventType) }}" aria-label="Edit {{ $eventType->name }}" title="{{ __('Edit') }}">
                                        <x-admin.table-action-icon name="edit" />
                                    </a>
                                    <form action="{{ route('admin.event-types.destroy', $eventType) }}" method="POST"
                                          data-delete-message="Delete the event type “{{ $eventType->name }}”?"
                                          data-confirm-title="Delete this event type?" data-confirm="Spaces will no longer be listed under it. This can't be undone." data-confirm-button="Delete event type">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="admin-button admin-table-icon admin-table-icon--danger"
                                                aria-label="Delete {{ $eventType->name }}" title="{{ __('Delete') }}">
                                            <x-admin.table-action-icon name="delete" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2">{{ $search === '' ? 'No event types yet.' : 'No event types match your search.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $eventTypes->onEachSide(1)->links('components.admin.pagination') }}
    </section>

    </div>
@endsection
