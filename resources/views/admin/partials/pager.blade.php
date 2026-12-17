{{-- Previous / next links for a LengthAwarePaginator. Usage: @include('admin.partials.pager', ['page' => $orders]) --}}
@if ($page->hasPages())
    <nav aria-label="Pages" class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <p class="font-mono text-sm text-muted">{{ $page->firstItem() }}–{{ $page->lastItem() }} of {{ $page->total() }}</p>
        <div class="flex items-center gap-2">
            @if ($page->onFirstPage())
                <span class="btn btn-ghost !min-h-10 !py-1.5 opacity-40" aria-disabled="true">← Newer</span>
            @else
                <a href="{{ $page->previousPageUrl() }}" rel="prev" class="btn btn-ghost !min-h-10 !py-1.5">← Newer</a>
            @endif
            <span class="px-1 text-sm font-semibold">Page {{ $page->currentPage() }} of {{ $page->lastPage() }}</span>
            @if ($page->hasMorePages())
                <a href="{{ $page->nextPageUrl() }}" rel="next" class="btn btn-ghost !min-h-10 !py-1.5">Older →</a>
            @else
                <span class="btn btn-ghost !min-h-10 !py-1.5 opacity-40" aria-disabled="true">Older →</span>
            @endif
        </div>
    </nav>
@endif
