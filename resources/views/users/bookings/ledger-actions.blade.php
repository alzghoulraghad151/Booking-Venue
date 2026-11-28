{{-- Actions for one booking in the My bookings ledger. Icon buttons in the row; icon + label in the details dialog. --}}
@php($labels = $labels ?? false)
@php($cls = $labels ? 'nbl-btn' : 'nbl-icon')

@if ($canPay)
    <form method="POST" action="{{ route('my-bookings.checkout', $b) }}">
        @csrf
        <button type="submit" class="{{ $cls }}" title="Pay now (USD sandbox)" aria-label="Pay now"><i data-lucide="credit-card"></i>@if ($labels) Pay now @endif</button>
    </form>
@endif

@if ($row->status === 'confirmed' && $row->start)
    <button type="button" class="{{ $cls }}" title="Add to calendar" aria-label="Add to calendar"
            data-ics-title="{{ $row->spaceNames }}{{ $row->venue ? ' · '.$row->venue->name : '' }}"
            data-ics-start="{{ $row->start->copy()->utc()->format('Ymd\THis\Z') }}"
            data-ics-end="{{ ($row->end ?? $row->start)->copy()->utc()->format('Ymd\THis\Z') }}"
            data-ics-location="{{ $place }}"
            data-ics-id="convene-booking-{{ $b->id }}"><i data-lucide="calendar-plus"></i>@if ($labels) Add to calendar @endif</button>
@endif

@if ($canCancel)
    <form method="POST" action="{{ route('my-bookings.cancel', $b) }}" data-confirm-title="Cancel this booking?" data-confirm="The venue will see that you cancelled it. This can't be undone." data-confirm-button="Cancel booking" data-confirm-cancel="Keep booking">
        @csrf
        <button type="submit" class="{{ $cls }} {{ $cls }}--red" title="Cancel booking" aria-label="Cancel booking"><i data-lucide="circle-x"></i>@if ($labels) Cancel booking @endif</button>
    </form>
@endif

@if (in_array($row->group, ['completed', 'cancelled'], true) && $row->space)
    <a class="{{ $cls }}" href="{{ route('spaces.show', $row->space) }}" title="Book again" aria-label="Book {{ $row->space->name }} again"><i data-lucide="rotate-ccw"></i>@if ($labels) Book again @endif</a>
@endif
