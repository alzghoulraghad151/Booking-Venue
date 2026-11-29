@extends('layouts.admin')

@section('title', __('Admin - Manage Users'))
@section('hide-layout-heading', '1')

@section('content')
    <x-admin.list-heading title="{{ __('Manage Users') }}" description="Find accounts by name, email, or phone and manage their roles and status." :action-url="route('admin.users.create')" action-label="{{ __('Create user') }}" />
    <x-admin.list-heading title="Manage Users" description="Find accounts by name, email, or phone and manage their roles and status." :action-url="route('admin.users.create')" action-label="Create user" />
    <div class="cv-data-list">


    @if (session('success'))
        <p role="status">{{ session('success') }}</p>
    @endif

    <div class="admin-users-toolbar">
        <form class="admin-users-filters" action="{{ route('admin.users.index') }}" method="GET">

            <input type="search" name="search" aria-label="Search users" placeholder="Name, email, or phone" value="{{ $filters['search'] }}">

            <select name="role" aria-label="{{ __('Role') }}">
                <option value="">{{ __('All Roles') }}</option>
        <x-admin.table-filters :action="route('admin.users.index')">
        <div class="cv-field cv-field--search">
            <label for="admin-users-index-search">Search</label>
            <input type="search" placeholder="Name, email, or phone" id="admin-users-index-search" name="search" aria-label="Search users" value="{{ $filters['search'] }}">
        </div>
        <div class="cv-field">
            <label for="admin-users-index-role">Role</label>
            <select id="admin-users-index-role" name="role" aria-label="Role">
                <option value="">All Roles</option>
                <option value="organizer" @selected($filters['role'] === 'organizer')>
                    {{ __('Organizer') }}
                </option>
                <option value="venue_owner" @selected($filters['role'] === 'venue_owner')>
                    Venue Owner
                </option>
                <option value="admin" @selected($filters['role'] === 'admin')>
                    Admin
                </option>
            </select>

            <select name="status" aria-label="{{ __('Status') }}">
        </div>
        <div class="cv-field">
            <label for="admin-users-index-status">Status</label>
            <select id="admin-users-index-status" name="status" aria-label="Status">
                <option value="">All Statuses</option>
                <option value="active" @selected($filters['status'] === 'active')>
                    {{ __('Active') }}
                </option>
                <option value="suspended" @selected($filters['status'] === 'suspended')>
                    Suspended
                </option>
            </select>

            <select name="sort" aria-label="{{ __('Sort by') }}">
                <option value="created_at" @selected($filters['sort'] === 'created_at')>
                    Registration Date
                </option>
                <option value="name" @selected($filters['sort'] === 'name')>
                    {{ __('Name') }}
                </option>
                <option value="email" @selected($filters['sort'] === 'email')>
                    {{ __('Email') }}
                </option>
                <option value="role" @selected($filters['sort'] === 'role')>
                    {{ __('Role') }}
                </option>
                <option value="status" @selected($filters['sort'] === 'status')>
                    {{ __('Status') }}
                </option>
            </select>

            <select name="direction" aria-label="Sort direction">
                <option value="asc" @selected($filters['direction'] === 'asc')>
                    {{ __('Ascending') }}
                </option>
                <option value="desc" @selected($filters['direction'] === 'desc')>
                    {{ __('Descending') }}
                </option>
            </select>

            <select name="per_page" aria-label="Users per page">
                <option value="5" @selected($filters['per_page'] === '5')>
                    5 users
                </option>
                <option value="10" @selected($filters['per_page'] === '10')>
                    10 users
                </option>
                <option value="20" @selected($filters['per_page'] === '20')>
                    20 users
                </option>
                <option value="50" @selected($filters['per_page'] === '50')>
                    50 users
                </option>
            </select>

            <button class="admin-button admin-filter-submit" type="submit">{{ __('Apply filters') }}</button>

        </form>
        </div>
    </x-admin.table-filters>
    </div>


    <div class="admin-list-panel">
    <div class="dashboard-table-wrap" tabindex="0" role="region" aria-label="Users table">
    <table class="cv-table-balanced cv-table-aligned" data-table-kind="admin-users-index">
            <colgroup><col style="width: 26%"><col style="width: 15%"><col style="width: 12%"><col style="width: 14%"><col style="width: 15%"><col style="width: 18%"></colgroup>

        <thead>
            <tr>
                <th>ID</th>
                <th>{{ __('Name') }}</th>
                <th>{{ __('Email') }}</th>
                <th>{{ __('Phone') }}</th>
                <th>{{ __('Role') }}</th>
                <th>{{ __('Status') }}</th>
                <th>User</th>
                <th>Phone</th>
                <th>Role</th>
                <th>Status</th>
                <th>Registration Date</th>
                <th scope="col" class="admin-table-actions">{{ __('Actions') }}</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($users as $user)
                <tr>
                    <td><x-admin.table-identity :name="$user->name" :subtitle="$user->email" /></td>
                    <td>{{ $user->phone ?? 'Not provided' }}</td>
                    <td><span class="cv-role">{{ ucwords(str_replace('_', ' ', $user->role)) }}</span></td>
                    <td><x-admin.table-status :status="$user->status" /></td>
                    <td>{{ $user->created_at->format('Y-m-d') }}</td>
                    <td class="admin-table-actions">
                        <div class="admin-table-action-group">
                            <a class="admin-table-icon" href="{{ route('admin.users.show', $user) }}" aria-label="View {{ $user->name }}" title="View">
                                        <x-admin.table-action-icon name="view" />
                                    </a>
                            <a data-edit-dialog class="admin-table-icon" href="{{ route('admin.users.edit', $user) }}" aria-label="Edit {{ $user->name }}" title="{{ __('Edit') }}">
                                <x-admin.table-action-icon name="edit" />
                            </a>
                            @if (auth()->id() !== $user->id && Route::has('admin.users.status'))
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
                    <td colspan="8">{{ __('No users found.') }}</td>
                    <td colspan="6">No users found.</td>
                </tr>
            @endforelse
        </tbody>

    </table>
    </div>
    {{ $users->links('components.admin.pagination') }}
    </div>

    </div>
@endsection
