@props(['count'])
<div class="cv-table-footer" data-local-pagination>
    <p data-page-summary>{{ __('Showing') }} {{ $count ? 1 : 0 }}–{{ $count }} {{ __('of') }} {{ $count }}</p>
    <nav class="admin-pagination-links" aria-label="{{ __('Table pagination') }}" data-page-controls></nav>
</div>
