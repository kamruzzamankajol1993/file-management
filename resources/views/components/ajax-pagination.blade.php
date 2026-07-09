@php
    $totalRecords = method_exists($paginator, 'total') ? (int) $paginator->total() : 0;
    $firstItem = method_exists($paginator, 'firstItem') ? ($paginator->firstItem() ?? 0) : 0;
    $lastItem = method_exists($paginator, 'lastItem') ? ($paginator->lastItem() ?? 0) : 0;
    $currentPage = method_exists($paginator, 'currentPage') ? (int) $paginator->currentPage() : 1;
    $lastPage = method_exists($paginator, 'lastPage') ? (int) $paginator->lastPage() : 1;

    $visiblePages = [];
    $previousVisiblePage = null;
    $window = 2;

    for ($page = 1; $page <= $lastPage; $page++) {
        $shouldShowPage = $page === 1
            || $page === $lastPage
            || ($page >= ($currentPage - $window) && $page <= ($currentPage + $window));

        if ($shouldShowPage) {
            if (! is_null($previousVisiblePage) && $page > ($previousVisiblePage + 1)) {
                $visiblePages[] = '...';
            }

            $visiblePages[] = $page;
            $previousVisiblePage = $page;
        }
    }
@endphp

@if ($totalRecords > 0)
    <nav class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-3 ajax-pagination-wrap">
        <div class="text-muted small">
            Showing {{ $firstItem }} to {{ $lastItem }} of {{ $totalRecords }} records
        </div>

        @if ($paginator->hasPages())
            <ul class="pagination mb-0 custom-pagination">
                <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ $paginator->onFirstPage() ? '#' : $paginator->url(1) }}" data-page-link>First</a>
                </li>

                <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ $paginator->previousPageUrl() ?: '#' }}" data-page-link>Previous</a>
                </li>

                @foreach ($visiblePages as $page)
                    @if ($page === '...')
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                    @else
                        <li class="page-item {{ $page === $currentPage ? 'active' : '' }}">
                            <a class="page-link" href="{{ $paginator->url($page) }}" data-page-link>{{ $page }}</a>
                        </li>
                    @endif
                @endforeach

                <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">
                    <a class="page-link" href="{{ $paginator->nextPageUrl() ?: '#' }}" data-page-link>Next</a>
                </li>

                <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">
                    <a class="page-link" href="{{ $paginator->hasMorePages() ? $paginator->url($lastPage) : '#' }}" data-page-link>Last</a>
                </li>
            </ul>
        @endif
    </nav>
@endif
