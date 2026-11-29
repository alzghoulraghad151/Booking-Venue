@extends('layouts.admin')

@section('title', __('Admin - User Details'))
@section('hide-layout-heading', '1')

@section('content')
    <div class="admin-record">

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
                <h1>{{ __('User Details') }}</h1>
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

        <section class="user-details">

            <h2>{{ $user->name }}</h2>

            <dl>
                <dt>{{ __('User ID') }}</dt>
                <dd>{{ $user->id }}</dd>

                <dt>{{ __('Name') }}</dt>
                <dd>{{ $user->name }}</dd>

                <dt>{{ __('Email') }}</dt>
                <dd>{{ $user->email }}</dd>

                <dt>{{ __('Phone') }}</dt>
                <dd>{{ $user->phone ?? 'Not provided' }}</dd>

                <dt>{{ __('Role') }}</dt>
                <dd>{{ $user->role }}</dd>

                <dt>{{ __('Status') }}</dt>
                <dd>{{ $user->status }}</dd>

                <dt>Registration Date</dt>
                <dd>{{ $user->created_at->format('Y-m-d H:i') }}</dd>
            </dl>

        </section>

    </div>
@endsection
