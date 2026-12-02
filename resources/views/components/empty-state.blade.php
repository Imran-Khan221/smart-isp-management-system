@props(['icon' => 'bi-inbox', 'title' => 'No records found', 'message' => 'Try adjusting your search or filter criteria.'])

<div class="text-center py-5 px-3">
    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light text-muted mb-3" style="width: 64px; height: 64px;">
        <i class="bi {{ $icon }} fs-2"></i>
    </div>
    <h6 class="fw-bold text-dark mb-1">{{ $title }}</h6>
    <p class="text-muted small mb-0">{{ $message }}</p>
    @if($slot->isNotEmpty())
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>
