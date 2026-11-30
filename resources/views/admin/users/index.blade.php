@extends('layouts.admin')

@section('title', __('Admin - Manage Users'))
@section('hide-layout-heading', '1')

@section('content')
    <x-admin.list-heading title="{{ __('Manage Users') }}" description="{{ __('Find accounts by name, email, or phone and manage their roles and status.') }}" :action-url="route('admin.users.create')" action-label="{{ __('Create user') }}" />
    <div class="cv-data-list">


    @if (session('success'))
        <p role="status">{{ __(session('success')) }}</p>
    @endif

    @if ($pendingOwners > 0 && $filters['status'] !== 'pending')
        <p role="status" class="admin-pending-owners">
            {{ trans_choice(':count venue owner is waiting for approval.|:count venue owners are waiting for approval.', $pendingOwners, ['count' => $pendingOwners]) }}
            <a href="{{ route('admin.users.index', ['role' => 'venue_owner', 'status' => 'pending']) }}">{{ __('Review requests') }}</a>
        </p>
    @endif

    <div class="admin-users-toolbar">
        <x-admin.table-filters :action="route('admin.users.index')">
        <div class="cv-field cv-field--search">
            <label for="admin-users-index-search">{{ __('Search') }}</label>
            <input type="search" placeholder="{{ __('Name, email, or phone') }}" id="admin-users-index-search" name="search" aria-label="{{ __('Search users') }}" value="{{ $filters['search'] }}">
        </div>
        <div class="cv-field">
            <label for="admin-users-index-role">{{ __('Role') }}</label>
            <select id="admin-users-index-role" name="role" aria-label="{{ __('Role') }}">
                <option value="">{{ __('All Roles') }}</option>
                <option value="organizer" @selected($filters['role'] === 'organizer')>
                    {{ __('Organizer') }}
                </option>
                <option value="venue_owner" @selected($filters['role'] === 'venue_owner')>
                    {{ __('Venue Owner') }}
                </option>
                <option value="admin" @selected($filters['role'] === 'admin')>
                    Admin
                </option>
            </select>
        </div>
        <div class="cv-field">
            <label for="admin-users-index-status">{{ __('Status') }}</label>
            <select id="admin-users-index-status" name="status" aria-label="{{ __('Status') }}">
                <option value="">{{ __('All Statuses') }}</option>
                <option value="pending" @selected($filters['status'] === 'pending')>
                    {{ __('Pending') }}
                </option>
                <option value="active" @selected($filters['status'] === 'active')>
                    {{ __('Active') }}
                </option>
                <option value="suspended" @selected($filters['status'] === 'suspended')>
                    {{ __('Suspended') }}
                </option>
            </select>
        </div>
    </x-admin.table-filters>
    </div>


    <div class="admin-list-panel">
    <div class="dashboard-table-wrap" tabindex="0" role="region" aria-label="{{ __('Users table') }}">
    <table class="dashboard-table cv-admin-list-table" data-table-kind="admin-users-index">
            <colgroup><col style="width: 35%"><col><col><col><col class="cv-admin-actions-col cv-admin-actions-col--three"></colgroup>

        <thead>
            <tr>
                <th scope="col">{{ __('User') }}</th>
                <th scope="col">{{ __('Role') }}</th>
                <th scope="col">{{ __('Status') }}</th>
                <th scope="col">{{ __('Registered on') }}</th>
                <th scope="col" class="admin-table-actions">{{ __('Actions') }}</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($users as $user)
                <tr>
                    <td data-label="{{ __('User') }}" data-wide><x-admin.table-identity :name="$user->name" :subtitle="$user->email" :detail="$user->phone" /></td>
                    <td data-label="{{ __('Role') }}"><span class="cv-role">{{ __(ucwords(str_replace('_', ' ', $user->role))) }}</span></td>
                    <td data-label="{{ __('Status') }}"><x-admin.table-status :status="$user->status" /></td>
                    <td data-label="{{ __('Registered on') }}">{{ $user->created_at->format('d M Y') }}</td>
                    <td class="admin-table-actions">
                        <div class="admin-table-action-group">
                            <a class="admin-table-icon" href="{{ route('admin.users.show', $user) }}" aria-label="View {{ $user->name }}" title="{{ __('View') }}">
                                        <x-admin.table-action-icon name="view" />
                                    </a>
                            <a data-edit-dialog class="admin-table-icon" href="{{ route('admin.users.edit', $user) }}" aria-label="Edit {{ $user->name }}" title="{{ __('Edit') }}">
                                <x-admin.table-action-icon name="edit" />
                            </a>
                            @if ($user->status === 'pending' && Route::has('admin.users.status'))
                                {{-- Owner sign-up waiting for approval: approve or reject. --}}
                                <form action="{{ route('admin.users.status', $user) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="active">
                                    <button class="admin-button admin-table-icon" type="submit"
                                            aria-label="{{ __('Approve') }} {{ $user->name }}" title="{{ __('Approve') }}">
                                        <x-admin.table-action-icon name="activate" />
                                    </button>
                                </form>
                                <form action="{{ route('admin.users.status', $user) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="suspended">
                                    <button class="admin-button admin-table-icon admin-table-icon--danger" type="submit"
                                            aria-label="{{ __('Reject') }} {{ $user->name }}" title="{{ __('Reject') }}">
                                        <x-admin.table-action-icon name="suspend" />
                                    </button>
                                </form>
                            @elseif (auth()->id() !== $user->id && Route::has('admin.users.status'))
                                <form action="{{ route('admin.users.status', $user) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $user->status === 'active' ? 'suspended' : 'active' }}">
                                    <button @class(['admin-button', 'admin-table-icon', 'admin-table-icon--danger' => $user->status === 'active'])
                                            type="submit" aria-label="{{ $user->status === 'active' ? 'Suspend' : 'Activate' }} {{ $user->name }}"
                                            title="{{ $user->status === 'active' ? 'Suspend' : 'Activate' }}">
                                        <x-admin.table-action-icon :name="$user->status === 'active' ? 'suspend' : 'activate'" />
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">{{ __('No users found.') }}</td>
                </tr>
            @endforelse
        </tbody>

    </table>
    </div>
    {{ $users->links('components.admin.pagination') }}
    </div>

    </div>
@endsection
