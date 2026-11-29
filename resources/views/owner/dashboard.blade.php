@extends('layouts.owner')

@section('title', __('Owner Dashboard'))
@section('subtitle', __('Track your venues, spaces, and booking activity.'))

@section('content')
    @include('dashboard.overview', ['isOwner' => true])
@endsection
