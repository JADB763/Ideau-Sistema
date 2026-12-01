{{-- Usada com $lista->links('components.paginacao'). --}}
@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Paginação">
        @if ($paginator->onFirstPage())
            <span></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}">← Anterior</a>
        @endif
        <span class="muted">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }} · {{ $paginator->total() }} registros</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}">Próxima →</a>
        @else
            <span></span>
        @endif
    </nav>
@endif
