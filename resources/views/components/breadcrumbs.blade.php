@props(['items' => []])

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0 small">
        <li class="breadcrumb-item"><a href="{{ auth()->user()?->isCustomer() ? route('portal.dashboard') : route('dashboard') }}" class="text-decoration-none"><i class="bi bi-house-door me-1"></i>Home</a></li>
        @foreach($items as $label => $url)
            @if($loop->last || !$url)
                <li class="breadcrumb-item active fw-semibold" aria-current="page">{{ $label }}</li>
            @else
                <li class="breadcrumb-item"><a href="{{ $url }}" class="text-decoration-none">{{ $label }}</a></li>
            @endif
        @endforeach
    </ol>
</nav>
