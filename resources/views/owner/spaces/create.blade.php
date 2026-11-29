@extends('layouts.owner')

@section('title', __('Add space'))
@section('hide-layout-heading', '1')

@section('content')
<div>
        <x-admin.title-row>
            <h1>{{ __('Add a space') }}</h1>
        </x-admin.title-row>
        @if ($venues->isEmpty())
            <p>{{ __('You need an existing venue before adding a space.') }}</p>
        @else
            @include('owner.spaces._form', ['space' => null, 'editing' => false])
        @endif
    </div>
@endsection
