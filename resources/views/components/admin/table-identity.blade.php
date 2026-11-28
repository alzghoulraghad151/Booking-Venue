@props(['name', 'subtitle' => null])
<span class="cv-identity">
    <span class="cv-identity-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($name), 0, 1)) }}</span>
    <span class="cv-identity-copy">
        <span class="cv-identity-name">{{ $name }}</span>
        @if ($subtitle)<span class="cv-identity-subtitle" title="{{ $subtitle }}">{{ $subtitle }}</span>@endif
    </span>
</span>
