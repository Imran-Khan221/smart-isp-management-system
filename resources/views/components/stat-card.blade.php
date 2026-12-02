@props(['title', 'value', 'subtitle' => null, 'icon' => 'bi-graph-up', 'variant' => 'cyan', 'href' => null])

@if($href)<a href="{{ $href }}" class="text-decoration-none d-block">@endif
<div {{ $attributes->merge(['class' => "kpi-tile kpi-{$variant} h-100"]) }}>
    <div class="d-flex justify-content-between align-items-start gap-2">
        <div>
            <div class="small text-white-50 fw-semibold">{{ $title }}</div>
            <div class="fs-3 fw-bold mt-1 lh-sm">{{ $value }}</div>
            @if($subtitle)
                <div class="mt-2 text-white-50" style="font-size: 0.74rem;">{{ $subtitle }}</div>
            @endif
        </div>
        <div class="kpi-icon-bg flex-shrink-0">
            <i class="bi {{ $icon }}"></i>
        </div>
    </div>
</div>
@if($href)</a>@endif
