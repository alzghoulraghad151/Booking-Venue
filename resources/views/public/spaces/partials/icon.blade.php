{{-- Inline line icons for the space details page. Usage: @include('public.spaces.partials.icon', ['name' => 'users']) --}}
<svg class="sd-icon {{ $class ?? '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
@switch($name)
    {{-- ---------- Layouts (seen from above) ---------- --}}
    @case('layout-theatre')
        <path d="M5 4h14" stroke-width="2.2"/>
        @foreach ([9, 13.5, 18] as $y)
            @foreach ([5, 9.67, 14.33, 19] as $x)
                <circle cx="{{ $x }}" cy="{{ $y }}" r="1.3" fill="currentColor" stroke="none"/>
            @endforeach
        @endforeach
        @break
    @case('layout-banquet')
        <circle cx="12" cy="12" r="4.2"/>
        @foreach ([[12, 4.2], [18.8, 8.1], [18.8, 15.9], [12, 19.8], [5.2, 15.9], [5.2, 8.1]] as [$x, $y])
            <circle cx="{{ $x }}" cy="{{ $y }}" r="1.3" fill="currentColor" stroke="none"/>
        @endforeach
        @break
    @case('layout-boardroom')
        <rect x="7.5" y="4" width="9" height="16" rx="1.5"/>
        @foreach ([7, 12, 17] as $y)
            <circle cx="4.2" cy="{{ $y }}" r="1.3" fill="currentColor" stroke="none"/>
            <circle cx="19.8" cy="{{ $y }}" r="1.3" fill="currentColor" stroke="none"/>
        @endforeach
        @break
    @case('layout-classroom')
        <path d="M4 4h16" stroke-width="2.2"/>
        @foreach ([9, 16] as $y)
            <rect x="3.5" y="{{ $y }}" width="7" height="2.4" rx=".6"/>
            <rect x="13.5" y="{{ $y }}" width="7" height="2.4" rx=".6"/>
            @foreach ([5.5, 8.5, 15.5, 18.5] as $x)
                <circle cx="{{ $x }}" cy="{{ $y + 4.4 }}" r="1" fill="currentColor" stroke="none"/>
            @endforeach
        @endforeach
        @break
    @case('layout-ushape')
        <path d="M6 4v14h12V4"/>
        @foreach ([6, 10, 14] as $y)
            <circle cx="3" cy="{{ $y }}" r="1.2" fill="currentColor" stroke="none"/>
            <circle cx="21" cy="{{ $y }}" r="1.2" fill="currentColor" stroke="none"/>
        @endforeach
        @foreach ([8.5, 12, 15.5] as $x)
            <circle cx="{{ $x }}" cy="21" r="1.2" fill="currentColor" stroke="none"/>
        @endforeach
        @break
    @case('layout-cabaret')
        <circle cx="12" cy="10" r="4.2"/>
        @foreach ([[5.6, 13.2], [8, 17.2], [12, 18.6], [16, 17.2], [18.4, 13.2]] as [$x, $y])
            <circle cx="{{ $x }}" cy="{{ $y }}" r="1.3" fill="currentColor" stroke="none"/>
        @endforeach
        @break
    @case('layout-standing')
        @foreach ([[6, 7], [12, 5], [18, 8], [8, 13], [15, 12.5], [5, 18.5], [11.5, 18], [18.5, 17.5]] as [$x, $y])
            <circle cx="{{ $x }}" cy="{{ $y }}" r="1.6" fill="currentColor" stroke="none"/>
        @endforeach
        @break
    @case('layout-generic')
        <rect x="4" y="4" width="16" height="16" rx="2"/>
        <path d="M4 12h16M12 4v16"/>
        @break

    {{-- ---------- UI ---------- --}}
    @case('users')
        <circle cx="9" cy="8" r="3.2"/><path d="M3 19.5a6 6 0 0 1 12 0M16 5.2a3.2 3.2 0 0 1 0 6M18 14.2a6 6 0 0 1 3 5.3"/>
        @break
    @case('pin')
        <path d="M12 21.5s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="9.5" r="2.5"/>
        @break
    @case('calendar')
        <rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 9.5h17M8 3v4M16 3v4M7.5 13h2M11 13h2M14.5 13h2M7.5 16.5h2M11 16.5h2"/>
        @break
    @case('layout')
        <rect x="3.5" y="3.5" width="17" height="17" rx="2"/><path d="M3.5 9h17M9 9v11.5"/>
        @break
    @case('event')
        <path d="M12 3l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.3l-5.2 2.8 1-5.8-4.3-4.1 5.9-.8z"/>
        @break
    @case('info')
        <circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.6v.2"/>
        @break
    @case('clock')
        <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2"/>
        @break
    @case('check')
        <path d="M5 12.5l4.2 4.2L19 7"/>
        @break
    @case('camera')
        <path d="M3 8.5a2 2 0 0 1 2-2h2.5L9 4.5h6l1.5 2H19a2 2 0 0 1 2 2V18a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><circle cx="12" cy="13" r="3.5"/>
        @break
    @case('external')
        <path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>
        @break
    @case('directions')
        <path d="M12 2.5l9.5 9.5-9.5 9.5L2.5 12z"/><path d="M9 14v-2.5a1.5 1.5 0 0 1 1.5-1.5H15M13 8l2 2-2 2"/>
        @break
    @case('shield')
        <path d="M12 2.5l7.5 3v6c0 4.6-3.2 8.4-7.5 10-4.3-1.6-7.5-5.4-7.5-10v-6z"/><path d="M8.8 12l2.2 2.2 4.2-4.4"/>
        @break
    @case('close')
        <path d="M6 6l12 12M18 6L6 18"/>
        @break
    @case('arrow-right')
        <path d="M5 12h14M13 6l6 6-6 6"/>
        @break
    @case('package')
        <path d="M3.5 7.5L12 3l8.5 4.5v9L12 21l-8.5-4.5z"/><path d="M3.5 7.5L12 12l8.5-4.5M12 12v9"/>
        @break
    @default
        <circle cx="12" cy="12" r="8"/><path d="M8.5 12.2l2.4 2.4 4.6-4.8"/>
@endswitch
</svg>
