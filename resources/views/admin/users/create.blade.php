@extends('layouts.admin')

@section('title', __('Create user'))
@section('hide-layout-heading', '1')

@section('content')
    <div class="admin-record">
        <h1>{{ __('Create user') }}</h1>
        @include('admin.users._form', ['user' => null, 'editing' => false])
    </div>
@endsection
