@props(['paginator'])

@if($paginator && $paginator->hasPages())
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-3 pt-2 border-top">
        <div class="small text-muted">
            Showing {{ $paginator->firstItem() }} to {{ $paginator->lastItem() }} of {{ $paginator->total() }} entries
        </div>
        <div>
            {{ $paginator->links('vendor.pagination.numbers-only') }}
        </div>
    </div>
@endif
