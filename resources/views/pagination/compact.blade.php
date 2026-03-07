@if ($paginator->hasPages())
    <nav class="pagination-compact" role="navigation" aria-label="Paginacion">
        <div class="pagination-compact-meta">
            Mostrando {{ $paginator->firstItem() ?? 0 }} a {{ $paginator->lastItem() ?? 0 }} de {{ $paginator->total() }} resultados
        </div>
        <div class="pagination-compact-links">
            @if ($paginator->onFirstPage())
                <span class="page-btn disabled">Primera</span>
            @else
                <a class="page-btn" href="{{ $paginator->url(1) }}">Primera</a>
            @endif

            @if ($paginator->onFirstPage())
                <span class="page-btn disabled">Anterior</span>
            @else
                <a class="page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">Anterior</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="page-sep">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="page-btn active">{{ $page }}</span>
                        @else
                            <a class="page-btn" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente</a>
            @else
                <span class="page-btn disabled">Siguiente</span>
            @endif

            @if ($paginator->currentPage() >= $paginator->lastPage())
                <span class="page-btn disabled">Ultima</span>
            @else
                <a class="page-btn" href="{{ $paginator->url($paginator->lastPage()) }}">Ultima</a>
            @endif
        </div>
    </nav>
@endif
