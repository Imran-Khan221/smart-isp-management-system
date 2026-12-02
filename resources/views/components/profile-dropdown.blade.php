@php
    $user = auth()->user();
@endphp

<div class="dropdown">
    <button class="btn btn-light btn-sm border d-flex align-items-center gap-2 px-2 py-1" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold" style="width: 28px; height: 28px; font-size: 0.78rem;">
            {{ strtoupper(substr($user?->name ?? 'U', 0, 1)) }}
        </span>
        <span class="d-none d-sm-inline text-start lh-sm">
            <span class="d-block fw-semibold text-dark" style="font-size: 0.8rem;">{{ $user?->name }}</span>
            <span class="d-block text-muted" style="font-size: 0.68rem;">{{ $user?->role?->display_name }}</span>
        </span>
        <i class="bi bi-chevron-down small text-muted"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end shadow border-0">
        <li class="px-3 py-2 border-bottom">
            <div class="fw-semibold small">{{ $user?->name }}</div>
            <div class="text-muted" style="font-size: 0.75rem;">{{ $user?->email }}</div>
        </li>
        <li>
            <a class="dropdown-item py-2 small" href="{{ route('profile.edit') }}">
                <i class="bi bi-person-gear me-2"></i>Profile &amp; Password
            </a>
        </li>
        <li>
            <a class="dropdown-item py-2 small" href="{{ route('notifications.index') }}">
                <i class="bi bi-bell me-2"></i>Notifications
            </a>
        </li>
        <li><hr class="dropdown-divider"></li>
        <li>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="dropdown-item py-2 small text-danger fw-semibold">
                    <i class="bi bi-box-arrow-right me-2"></i>Sign Out
                </button>
            </form>
        </li>
    </ul>
</div>
