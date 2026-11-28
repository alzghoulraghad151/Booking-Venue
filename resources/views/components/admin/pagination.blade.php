<nav class="admin-pagination cv-template-pagination" aria-label="Pagination">
    <p>Showing <strong>{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }}</strong> of <strong>{{ $paginator->total() }}</strong></p>
    <div class="admin-pagination-links">
        @if ($paginator->onFirstPage())
            <span class="cv-page-arrow" aria-disabled="true" aria-label="Previous page"><svg aria-hidden="true" viewBox="0 0 20 20"><path d="m12 5-5 5 5 5"/></svg></span>
        @else
            <a class="cv-page-arrow" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page"><svg aria-hidden="true" viewBox="0 0 20 20"><path d="m12 5-5 5 5 5"/></svg></a>
        @endif
        @if ($paginator->lastPage() <= 1)
            <span class="admin-page-number" aria-current="page" aria-label="Page 1">1</span>
        @else
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="admin-page-number" aria-hidden="true">{{ $element }}</span>
                @else
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <span class="admin-page-number" aria-current="page" aria-label="Page {{ $page }}">{{ $page }}</span>
                        @else
                            <a class="admin-page-number" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        @endif
        @if ($paginator->hasMorePages())
            <a class="cv-page-arrow" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page"><svg aria-hidden="true" viewBox="0 0 20 20"><path d="m8 5 5 5-5 5"/></svg></a>
        @else
            <span class="cv-page-arrow" aria-disabled="true" aria-label="Next page"><svg aria-hidden="true" viewBox="0 0 20 20"><path d="m8 5 5 5-5 5"/></svg></span>
        @endif
    </div>
</nav>
