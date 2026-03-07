@if ($paginator->hasPages())
    <nav class="pagination-compact" role="navigation" aria-label="Paginacion">
        <div class="pagination-compact-meta">
            Mostrando {{ $paginator->firstItem() ?? 0 }} a {{ $paginator->lastItem() ?? 0 }}
        </div>
        <div class="pagination-compact-links">
            @if ($paginator->onFirstPage())
                <span class="page-btn disabled">Anterior</span>
            @else
                <a class="page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">Anterior</a>
            @endif

            @if ($paginator->hasMorePages())
                <a class="page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente</a>
            @else
                <span class="page-btn disabled">Siguiente</span>
            @endif
        </div>
    </nav>
@endif
