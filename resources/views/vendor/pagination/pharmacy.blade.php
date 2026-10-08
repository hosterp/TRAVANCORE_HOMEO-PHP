@if ($paginator->hasPages())
    <nav class="pharmacy-pagination" role="navigation" aria-label="Pagination Navigation">
        <p class="pharmacy-pagination-meta">
            Showing
            @if ($paginator->firstItem())
                <strong>{{ $paginator->firstItem() }}</strong>
                to
                <strong>{{ $paginator->lastItem() }}</strong>
            @else
                {{ $paginator->count() }}
            @endif
            of
            <strong>{{ $paginator->total() }}</strong>
        </p>

        <ul class="pharmacy-pagination-links">
            @if ($paginator->onFirstPage())
                <li><span class="is-disabled" aria-disabled="true">Previous</span></li>
            @else
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="is-disabled">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li><span class="is-active" aria-current="page">{{ $page }}</span></li>
                        @else
                            <li><a href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a></li>
            @else
                <li><span class="is-disabled" aria-disabled="true">Next</span></li>
            @endif
        </ul>
    </nav>
@endif
