@extends('layouts.admin')

@section('title', __('Admin Dashboard'))
@section('subtitle', __('Track platform activity and see which bookings and venues need attention.'))

@section('content')
    @include('dashboard.overview', ['isOwner' => false])
@endsection
