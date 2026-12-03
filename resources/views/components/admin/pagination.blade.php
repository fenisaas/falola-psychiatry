@props(['paginator'])

@if ($paginator->hasPages())
    <nav aria-label="Pagination" class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-admin-muted">Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}</p>
        <div class="flex gap-2">
            @if ($paginator->previousPageUrl())
                <x-admin.button variant="outline" :href="$paginator->previousPageUrl()" rel="prev">Previous</x-admin.button>
            @endif
            @if ($paginator->nextPageUrl())
                <x-admin.button variant="outline" :href="$paginator->nextPageUrl()" rel="next">Next</x-admin.button>
            @endif
        </div>
    </nav>
@endif
