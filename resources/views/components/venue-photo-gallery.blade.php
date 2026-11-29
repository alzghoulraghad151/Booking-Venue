@props(['venue'])

@php
    $primary = $venue->images->firstWhere('is_primary', true) ?? $venue->images->first();
@endphp

@if ($primary)
    <div class="venue-photo-grid">
        <figure class="venue-photo--primary">
            <img src="{{ $primary->image_url }}" alt="{{ $venue->name }} — featured photo" loading="lazy">
            @if ($primary->is_primary)
                <figcaption>{{ __('Primary photo') }}</figcaption>
            @endif
        </figure>

        @foreach ($venue->images->except($primary->getKey()) as $image)
            <figure>
                <img src="{{ $image->image_url }}" alt="{{ $venue->name }} — additional photo {{ $loop->iteration }}" loading="lazy">
            </figure>
        @endforeach
    </div>
@else
    <p>{{ __('No photos have been uploaded for this venue.') }}</p>
@endif
