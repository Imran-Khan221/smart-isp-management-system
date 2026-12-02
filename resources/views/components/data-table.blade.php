@props(['paginator' => null, 'title' => null])

<div {{ $attributes->merge(['class' => 'saas-card']) }}>
    @if($title || isset($actions))
        <div class="saas-card-header">
            @if($title)
                <h6 class="fw-bold mb-0">{{ $title }}</h6>
            @endif
            @isset($actions)
                <div>{{ $actions }}</div>
            @endisset
        </div>
    @endif

    <div class="table-responsive">
        <table class="table table-isp table-hover mb-0 small">
            @isset($head)
                <thead>{{ $head }}</thead>
            @endisset
            <tbody>
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @if($paginator)
        <div class="px-3 pb-3">
            <x-pagination :paginator="$paginator" />
        </div>
    @endif
</div>
