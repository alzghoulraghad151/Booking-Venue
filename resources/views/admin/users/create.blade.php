@extends('layouts.admin')

@section('title', __('Create user'))
@section('hide-layout-heading', '1')

@section('content')
    <div class="admin-record">
        <x-admin.title-row>
            <h1>{{ __('Create user') }}</h1>
        </x-admin.title-row>
        @include('admin.users._form', ['user' => null, 'editing' => false])
    </div>
@endsection
