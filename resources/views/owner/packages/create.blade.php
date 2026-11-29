@extends('layouts.owner')

@section('title', __('Add Package'))
@section('hide-layout-heading', '1')

@section('content')
    <h1>{{ __('Add Package') }}</h1>

    <form class="admin-edit-form owner-editor management-create-grid" method="POST" action="{{ route('owner.packages.store') }}">
        @csrf

        <div>
            <label for="name">{{ __('Package Name') }}</label>
            <input id="name" name="name" type="text" maxlength="255" required>
        </div>


        <div>
            <label for="price">{{ __('Price (JOD)') }}</label>
            <input id="price" name="price" type="number" min="0.01" step="0.01" required>
        </div>

        <div>
            <label for="duration_minutes">{{ __('Duration (minutes)') }}</label>
            <input id="duration_minutes" name="duration_minutes" type="number" min="1" required>
        </div>

        <div>
            <label for="min_guests">{{ __('Minimum Guests') }}</label>
            <input id="min_guests" name="min_guests" type="number" min="1" required>
        </div>

        <div>
            <label for="max_guests">{{ __('Maximum Guests') }}</label>
            <input id="max_guests" name="max_guests" type="number" min="1" required>
        </div>

        <div>
            <label for="service_name_0">{{ __('Included service') }}</label>
            <input id="service_name_0" name="services[0][name]" type="text"
                   value="{{ old('services.0.name') }}" maxlength="255"
                   placeholder="e.g. Coffee service">
        </div>

        <div class="management-form-wide">
            <label for="description">{{ __('Description') }}</label>
            <textarea id="description" name="description" rows="2">{{ old('description') }}</textarea>
        </div>

        <fieldset @if ($spaces->isNotEmpty()) aria-describedby="space_ids_hint" @endif>
            <legend>Eligible Spaces</legend>

            @forelse ($spaces as $space)
                <div>
                    <label>
                        <input type="checkbox" name="space_ids[]" value="{{ $space->id }}"
                               @checked(in_array($space->id, (array) old('space_ids', [])))>
                        {{ $space->name }}
                    </label>
                </div>
            @empty
                <p>No spaces available. Add a space first.</p>
            @endforelse

            @if ($spaces->isNotEmpty())
            <p id="space_ids_hint">
                Select at least one eligible space to make this package bookable.
            </p>
            @endif

            @error('space_ids')
                <p role="alert">{{ $message }}</p>
            @enderror
        </fieldset>

        <div>
            <label for="event_type_ids">{{ __('Event Types') }}</label>
            <select id="event_type_ids" name="event_type_ids[]" multiple>
                @foreach ($eventTypes as $eventType)
                    <option value="{{ $eventType->id }}">{{ $eventType->name }}</option>
                @endforeach
            </select>
        </div>


        <x-admin.edit-actions :back-url="route('owner.packages.index')" save-label="Add package" />
    </form>
@endsection