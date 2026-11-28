@props(['count'])
<div class="cv-table-footer" data-local-pagination>
    <p data-page-summary>Showing {{ $count ? 1 : 0 }}–{{ $count }} of {{ $count }}</p>
    <nav class="admin-pagination-links" aria-label="Table pagination" data-page-controls></nav>
</div>
