@extends('layouts.admin')

@section('title', __('Admin - User Details'))
@section('hide-layout-heading', '1')

@section('content')
    <div class="admin-record cv-detail-page">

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

        <header class="admin-record-header">
            <div>
                <x-admin.title-row>
                    <h1>{{ $user->name }}</h1>
                </x-admin.title-row>
                <p class="admin-description">{{ __('Review the account’s contact details, access role, and current status.') }}</p>
            </div>


            <a class="admin-button admin-button--outline" href="{{ route('admin.users.index') }}">
                {{ __('Back to Users') }}
            </a>
            @if ($user->status === 'pending')
                {{-- Owner sign-up waiting for approval. --}}
                <form action="{{ route('admin.users.status', $user) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="active">
                    <button class="admin-button admin-button--primary" type="submit">{{ __('Approve owner') }}</button>
                </form>
                <form action="{{ route('admin.users.status', $user) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="suspended">
                    <button class="admin-button admin-button--danger" type="submit">{{ __('Reject') }}</button>
                </form>
            @endif
            <a data-edit-dialog class="admin-button admin-button--primary" href="{{ route('admin.users.edit', $user) }}">{{ __('Edit user') }}</a>
            <form data-delete-message="Move this user to trash? They will be hidden from active user lists." data-delete-action="Move to trash" action="{{ route('admin.users.destroy', $user) }}" method="POST"
                data-confirm-title="Move this user to trash?" data-confirm="{{ __('They will be hidden from the active user lists.') }}" data-confirm-button="Move to trash">
                @csrf
                @method('DELETE')
                <button class="admin-button admin-button--danger" type="submit">{{ __('Move to trash') }}</button>
            </form>
        </header>

        <section class="dashboard-panel" aria-labelledby="user-details-title">
            <h2 id="user-details-title">{{ __('Account details') }}</h2>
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
                    <dt>{{ __('Registered on') }}</dt>
                    <dd>{{ $user->created_at->format('d M Y, H:i') }}</dd>
                </div>
            </dl>
        </section>

    </div>
@endsection
