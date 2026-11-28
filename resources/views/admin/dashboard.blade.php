@extends('layouts.admin')

@section('title', 'Admin Dashboard')
@section('subtitle', 'Track commission, bookings, and venues across Jordan.')

@section('content')
    @include('dashboard.overview', ['isOwner' => false])
@endsection
