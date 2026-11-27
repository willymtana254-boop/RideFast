@if ($paginator->hasPages())
    <div class="pager-inner">
        @if ($paginator->onFirstPage())
            <span class="chip dim">← Prev</span>
        @else
            <button type="button" class="chip" wire:click="previousPage('{{ $paginator->getPageName() }}')">← Prev</button>
        @endif
        <span class="muted small">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <button type="button" class="chip" wire:click="nextPage('{{ $paginator->getPageName() }}')">Next →</button>
        @else
            <span class="chip dim">Next →</span>
        @endif
    </div>
@endif
