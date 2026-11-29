@extends('layouts.owner')

@section('title', __('Edit Package'))
@section('hide-layout-heading', '1')

@section('content')
    <x-admin.title-row>
        <h1>{{ __('Edit Package') }}</h1>
    </x-admin.title-row>

    <form class="admin-edit-form owner-editor package-editor package-editor--edit" method="POST" action="{{ route('owner.packages.update', ['id' => $package->id]) }}">
        @csrf
        @method('PATCH')

        <div class="package-name-field">
            <label for="name">{{ __('Package Name') }}</label>
            <input id="name" name="name" type="text" maxlength="255"
                   value="{{ old('name', $package->name) }}" required>
        </div>

        <div>
            <label for="price">{{ __('Price (JOD)') }}</label>
            <input id="price" name="price" type="number" min="0.01" step="0.01"
                   value="{{ old('price', $package->price) }}" required>
        </div>

        <div>
            <label for="duration_minutes">{{ __('Duration (minutes)') }}</label>
            <input id="duration_minutes" name="duration_minutes" type="number" min="1"
                   value="{{ old('duration_minutes', $package->duration_minutes) }}" required>
        </div>

        <div>
            <label for="min_guests">{{ __('Minimum Guests') }}</label>
            <input id="min_guests" name="min_guests" type="number" min="1"
                   value="{{ old('min_guests', $package->min_guests) }}" required>
        </div>

        <div>
            <label for="max_guests">{{ __('Maximum Guests') }}</label>
            <input id="max_guests" name="max_guests" type="number" min="1"
                   value="{{ old('max_guests', $package->max_guests) }}" required>
        </div>

        <div class="package-form-wide">
            <label for="description">{{ __('Description') }}</label>
            <textarea id="description" name="description" rows="2">{{ old('description', $package->description) }}</textarea>
        </div>

        @include('owner.packages._eligible-spaces', ['checkedSpaces' => (array) old('space_ids', $errors->any() ? [] : $selectedSpaceIds)])

        <div class="package-form-wide">
            @php
                $checkedEventTypes = (array) old('event_type_ids', $errors->any() ? [] : $selectedEventTypeIds);
                $checkedEventTypeNames = $eventTypes->whereIn('id', $checkedEventTypes)->pluck('name')->map(fn ($name) => __($name))->join(app()->isLocale('ar') ? '، ' : ', ');
            @endphp
            <span id="package-event-type-label" class="package-dropdown-label">{{ __('Event Types') }}</span>
            <details class="package-dropdown" data-selection-dropdown>
                <summary aria-labelledby="package-event-type-label package-event-type-selection">
                    <span id="package-event-type-selection" data-selection-summary>{{ $checkedEventTypeNames !== '' ? $checkedEventTypeNames : __('Select event types') }}</span>
                </summary>
                <div class="package-dropdown-options" role="group" aria-labelledby="package-event-type-label">
                    @forelse ($eventTypes as $eventType)
                        <label class="package-choice">
                            <input type="checkbox" name="event_type_ids[]" value="{{ $eventType->id }}"
                                   @checked(in_array($eventType->id, $checkedEventTypes))>
                            <span>{{ __($eventType->name) }}</span>
                        </label>
                    @empty
                        <p class="package-field-hint">{{ __('No event types available.') }}</p>
                    @endforelse
                </div>
            </details>
        </div>

        <fieldset>
            <legend>{{ __('Included Services') }}</legend>

            @foreach ($services as $service)
                <div class="package-service-row">
                    <div>
                        <label for="service_{{ $service->id }}">{{ __('Service name') }}</label>
                        <input id="service_{{ $service->id }}" type="text"
                               name="services[{{ $service->id }}][name]"
                               value="{{ old('services.' . $service->id . '.name', $service->name) }}"
                               maxlength="255">
                    </div>

                    <label class="package-choice">
                        <input type="checkbox"
                               name="services[{{ $service->id }}][remove]"
                               value="1"
                               @checked(old('services.' . $service->id . '.remove'))>
                        {{ __('Remove this service') }}
                    </label>
                </div>
            @endforeach

            <div>
                <label for="new_service">{{ __('Add a service') }}</label>
                <input id="new_service" name="services[new][name]" type="text"
                       value="{{ old('services.new.name') }}" maxlength="255">
            </div>
        </fieldset>

        <x-admin.edit-actions :back-url="route('owner.packages.index')" back-label="{{ __('Cancel') }}" save-label="{{ __('Save package') }}" />
    </form>
@endsection
