@php
    $checkedEventTypeNames = $eventTypes->whereIn('id', $checkedEventTypes)
        ->pluck('name')->map(fn ($name) => __($name))
        ->join(app()->isLocale('ar') ? '، ' : ', ');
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
