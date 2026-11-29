@extends('layouts.admin')

@section('title', __('Edit user'))
@section('hide-layout-heading', '1')

@section('content')
    <div class="admin-record">
        <x-admin.title-row>
            <h1>{{ __('Edit user') }}</h1>
        </x-admin.title-row>
        @include('admin.users._form', ['user' => $user, 'editing' => true])
    </div>
@endsection
