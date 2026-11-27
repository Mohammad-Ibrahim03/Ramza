@if($paginator->hasPages())
    @php
        $first = max(1, min($paginator->currentPage() - 1, $paginator->lastPage() - 2));
        $range = $paginator->getUrlRange($first, min($paginator->lastPage(), $first + 2));
    @endphp
    <nav class="compact-pagination" aria-label="Pagination">
        <ul class="pagination mb-0">
            <li @class(['page-item', 'disabled' => $paginator->onFirstPage()])>
                @if($paginator->onFirstPage())<span class="page-link" aria-disabled="true">&lsaquo;</span>
                @else<a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page">&lsaquo;</a>@endif
            </li>
            @foreach($range as $page => $url)
                <li @class(['page-item', 'active' => $page === $paginator->currentPage()])>
                    @if($page === $paginator->currentPage())<span class="page-link" aria-current="page">{{ $page }}</span>
                    @else<a class="page-link" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>@endif
                </li>
            @endforeach
            <li @class(['page-item', 'disabled' => !$paginator->hasMorePages()])>
                @if($paginator->hasMorePages())<a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page">&rsaquo;</a>
                @else<span class="page-link" aria-disabled="true">&rsaquo;</span>@endif
            </li>
        </ul>
        <small>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</small>
    </nav>
@endif
