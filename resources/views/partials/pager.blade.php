@if ($paginator->hasPages())
    <span class="muted">Showing {{ $paginator->firstItem() }} to {{ $paginator->lastItem() }} of {{ $paginator->total() }}</span>
    <span style="display: flex; gap: 4px">
        @if ($paginator->onFirstPage())<button class="btn btn-sm" disabled>Previous</button>@else<a class="btn btn-sm" href="{{ $paginator->previousPageUrl() }}">Previous</a>@endif
        @if ($paginator->hasMorePages())<a class="btn btn-sm" href="{{ $paginator->nextPageUrl() }}">Next</a>@else<button class="btn btn-sm" disabled>Next</button>@endif
    </span>
@endif
