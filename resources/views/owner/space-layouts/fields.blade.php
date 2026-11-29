@if ($errors->any())
    <ul role="alert">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif

<div>
    <label for="space_id">{{ __('Space') }}</label>
    <select id="space_id" name="space_id" required>
        <option value="">{{ __('Select a space') }}</option>
        @foreach ($spaces as $space)
            <option value="{{ $space->id }}"
                    @selected((string) old('space_id', $layout->space_id ?? '') === (string) $space->id)>
                {{ __(':name (capacity: :capacity)', ['name' => $space->name, 'capacity' => $space->capacity]) }}
            </option>
        @endforeach
    </select>
</div>

{{-- The owner picks the type; the stored name becomes "<space name> <type>" and the type sets
     the icon guests see. Only "Other" asks for a name. The icon preview and the name field
     follow the selected option with CSS :has() (convene-owner.css), so no script is needed. --}}
@php
    $selectedType = old('type', $layout->type ?? '');
    $customName = old('custom_name', isset($layout) && $layout->exists && $layout->hasCustomName()
        ? $layout->shortName($layout->space->name ?? '') : '');
@endphp
<div class="owner-layout-type">
    <label for="type">{{ __('Layout type') }}</label>
    <div class="owner-layout-type__control">
        <span class="owner-layout-type__icons" aria-hidden="true">
            @foreach (\App\Models\SpaceLayout::TYPES as $typeKey => $typeLabel)
                <span data-layout-icon="{{ $typeKey }}">@include('public.spaces.partials.icon', ['name' => \App\Models\SpaceLayout::iconFor($typeKey)])</span>
            @endforeach
        </span>
        <select id="type" name="type" required>
            <option value="">{{ __('Select a layout type') }}</option>
            @foreach (\App\Models\SpaceLayout::TYPES as $typeKey => $typeLabel)
                <option value="{{ $typeKey }}" @selected($selectedType === $typeKey)>{{ __($typeLabel) }}</option>
            @endforeach
        </select>
    </div>
    <p class="owner-layout-type__hint">{{ __('Guests see this name and its icon on your space page.') }}</p>
</div>

<div class="owner-layout-custom">
    <label for="custom_name">{{ __('Layout name') }} <span>{{ __('(for "Other")') }}</span></label>
    <input id="custom_name" name="custom_name" maxlength="60" value="{{ $customName }}" placeholder="{{ __('e.g. Hollow square') }}">
</div>

<div>
    <label for="capacity">{{ __('Capacity') }}</label>
    <input id="capacity" name="capacity" type="number" min="1"
           value="{{ old('capacity', $layout->capacity ?? '') }}"
           aria-describedby="capacity-hint" required>
    <p id="capacity-hint">{{ __('Use the capacity shown next to the selected space as the maximum.') }}</p>
</div>

<div>
    <label for="event_type_ids">{{ __('Event Types') }}</label>
    <select id="event_type_ids" name="event_type_ids[]" required>
    <option value="">{{ __('Select an event type') }}</option>
        @foreach ($eventTypes as $eventType)
            <option value="{{ $eventType->id }}"
                    @selected(in_array($eventType->id, (array) old('event_type_ids', isset($layout) && !$errors->any() ? $layout->eventTypes->modelKeys() : [])))>
                {{ __($eventType->name) }}
            </option>
        @endforeach
    </select>
</div>
