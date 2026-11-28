@extends('layouts.owner')

@section('title', 'Owner Dashboard')
@section('subtitle', 'Track profit, bookings, and activity at your venues.')

@section('content')
    @include('dashboard.overview', ['isOwner' => true])
@endsection
