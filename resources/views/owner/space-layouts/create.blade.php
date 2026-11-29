@extends('layouts.owner')

@section('title', __('Add Space Layout'))
@section('hide-layout-heading', '1')

@section('content')
<x-admin.title-row>
    <h1>{{ __('Add Space Layout') }}</h1>
</x-admin.title-row>

<form class="admin-edit-form owner-editor" action="{{ route('owner.space-layouts.store') }}" method="POST">
    @csrf
    @include('owner.space-layouts.fields')
    <x-admin.edit-actions :back-url="route('owner.space-layouts.index')" save-label="{{ __('Add space layout') }}" />
</form>
@endsection
