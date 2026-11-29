@props(['action'])
<form class="cv-table-filters cv-template-filters" action="{{ $action }}" method="GET" aria-label="{{ __('Table filters') }}" data-live-filters>
    <div class="cv-filter-fields">
        {{ $slot }}
        <div class="cv-filter-actions">
        <a class="admin-filter-reset" href="{{ $action }}" data-filter-reset>{{ __('Reset') }}</a>
        <button class="admin-button admin-filter-submit" type="submit">{{ __('Apply filters') }}</button>
        </div>
    </div>
    <span class="cv-filter-feedback" role="status" aria-live="polite" data-filter-feedback></span>
</form>
