@extends('layouts.owner')

@section('title', __('Edit space'))
@section('hide-layout-heading', '1')

@section('content')
<div>
        <x-admin.title-row>
            <h1>{{ __('Edit') }} {{ $space->name }}</h1>
        </x-admin.title-row>
        <p>Venue: {{ $space->venue->name }}</p>
        @include('owner.spaces._form', ['editing' => true])
    </div>
@endsection
