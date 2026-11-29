@props(['count'])
<nav class="admin-pagination cv-template-pagination" aria-label="{{ __('Table pagination') }}" data-owner-table-pagination>
    <p data-owner-page-summary>{{ __('Showing') }} <strong>{{ $count ? 1 : 0 }}–{{ $count }}</strong> {{ __('of') }} <strong>{{ $count }}</strong></p>
    <div class="admin-pagination-links" data-owner-page-controls></div>
</nav>
