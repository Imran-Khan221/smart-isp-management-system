@props(['size' => 36, 'showText' => true, 'light' => true])

<div {{ $attributes->merge(['class' => 'd-inline-flex align-items-center gap-2']) }}>
    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect width="48" height="48" rx="12" fill="{{ $light ? '#0EA5E9' : '#0F2942' }}" fill-opacity="{{ $light ? '0.18' : '1' }}"/>
        <path d="M12 31C12 24.3726 17.3726 19 24 19C30.6274 19 36 24.3726 36 31" stroke="#38BDF8" stroke-width="3" stroke-linecap="round"/>
        <path d="M17.5 31C17.5 27.4101 20.4101 24.5 24 24.5C27.5899 24.5 30.5 27.4101 30.5 31" stroke="#10B981" stroke-width="3" stroke-linecap="round"/>
        <path d="M7 31C7 21.6112 14.6112 14 24 14C33.3888 14 41 21.6112 41 31" stroke="{{ $light ? '#FFFFFF' : '#0EA5E9' }}" stroke-width="2.5" stroke-linecap="round" stroke-opacity="0.8"/>
        <circle cx="24" cy="32" r="3.5" fill="#10B981"/>
    </svg>
    @if($showText)
        <div class="lh-1">
            <span class="fw-bold tracking-tight {{ $light ? 'text-white' : 'text-dark' }}" style="font-size: 1.08rem;">SMART <span class="text-info">ISP</span></span>
            <div class="{{ $light ? 'text-white-50' : 'text-muted' }}" style="font-size: 0.68rem; letter-spacing: 0.08em;">MANAGEMENT PLATFORM</div>
        </div>
    @endif
</div>
