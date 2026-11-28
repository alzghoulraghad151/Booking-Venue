{{-- Convene "Portal" mark: an architectural arch standing on a threshold, with the
     open passage inside it in shemagh red. The arch and threshold use currentColor, so
     the mark is navy beside the wordmark on light grounds and ivory on navy ones.
     Usage: @include('partials.site.logo-mark') or with ['size' => 18, 'class' => '...'].
     Standalone files: public/images/convene-mark.svg, public/favicon.svg. --}}
@php($markHeight = $size ?? 26)
<svg class="cv-mark {{ $class ?? '' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 22 28"
     width="{{ round($markHeight * 22 / 28, 1) }}" height="{{ $markHeight }}" aria-hidden="true" focusable="false">
    <path d="M3.5 26.5V11a7.5 7.5 0 0 1 15 0v15.5" fill="none" stroke="currentColor" stroke-width="1.75"/>
    <path d="M7.5 26.5v-10a3.5 3.5 0 0 1 7 0v10z" style="fill: var(--nv-wine, #8A1F2C)"/>
    <path d="M1 26.5h20" stroke="currentColor" stroke-width="1.75"/>
</svg>
