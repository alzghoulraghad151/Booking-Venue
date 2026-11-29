@extends('layouts.admin')

@section('title', __('Admin - User Details'))
@section('hide-layout-heading', '1')

@section('content')
    <div class="admin-record cv-detail-page">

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

        <header class="admin-record-header">
            <div>
                <h1>{{ $user->name }}</h1>
                <p class="admin-description">Review the account’s contact details, access role, and current status.</p>
            </div>


            <a class="admin-button admin-button--outline" href="{{ route('admin.users.index') }}">
                Back to Users
            </a>
            <a data-edit-dialog class="admin-button admin-button--primary" href="{{ route('admin.users.edit', $user) }}">{{ __('Edit user') }}</a>
            <form data-delete-message="Move this user to trash? They will be hidden from active user lists." data-delete-action="Move to trash" action="{{ route('admin.users.destroy', $user) }}" method="POST"
                data-confirm-title="Move this user to trash?" data-confirm="They will be hidden from the active user lists." data-confirm-button="Move to trash">
                @csrf
                @method('DELETE')
                <button class="admin-button admin-button--danger" type="submit">Move to trash</button>
            </form>
        </header>

        <section class="dashboard-panel" aria-labelledby="user-details-title">
            <h2 id="user-details-title">Account details</h2>
            <dl class="cv-detail-facts">
                <div>
                    <dt>{{ __('Email') }}</dt>
                    <dd><a href="mailto:{{ $user->email }}">{{ $user->email }}</a></dd>
                </div>
                <div>
                    <dt>{{ __('Phone') }}</dt>
                    <dd>{{ $user->phone ?? 'Not provided' }}</dd>
                </div>
                <div>
                    <dt>{{ __('Role') }}</dt>
                    <dd>{{ ucfirst(str_replace('_', ' ', $user->role)) }}</dd>
                </div>
                <div>
                    <dt>{{ __('Status') }}</dt>
                    <dd><x-admin.table-status :status="$user->status" /></dd>
                </div>
                <div>
                    <dt>{{ __('User ID') }}</dt>
                    <dd>{{ $user->id }}</dd>
                </div>
                <div>
                    <dt>Registered on</dt>
                    <dd>{{ $user->created_at->format('d M Y, H:i') }}</dd>
                </div>
            </dl>
        </section>

    </div>
@endsection
