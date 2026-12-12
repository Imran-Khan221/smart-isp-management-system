@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show alert-auto-dismiss d-flex align-items-center gap-2 shadow-sm border-0" role="alert">
        <i class="bi bi-check-circle-fill fs-5"></i>
        <div>{{ session('success') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm border-0" role="alert">
        <i class="bi bi-exclamation-octagon-fill fs-5"></i>
        <div>{{ session('error') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('success') || session('error'))
    <div class="toast-container position-fixed end-0 p-3" style="top: 68px; z-index: 1080;">
        <div class="toast isp-live-toast align-items-center text-white border-0 shadow-lg {{ session('success') ? 'bg-success' : 'bg-danger' }}" role="status" aria-live="polite" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body small fw-medium">
                    <i class="bi {{ session('success') ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' }} me-1"></i>
                    {{ session('success') ?? session('error') }}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>
@endif

@if(session('status'))
    <div class="alert alert-info alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm border-0" role="alert">
        <i class="bi bi-info-circle-fill fs-5"></i>
        <div>
            {{ session('status') }}
            @if(session('demo_reset_url'))
                <div class="mt-1"><a href="{{ session('demo_reset_url') }}" class="fw-semibold text-decoration-underline">Open Local Password Reset Link</a></div>
            @endif
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0" role="alert">
        <div class="fw-semibold mb-1"><i class="bi bi-shield-exclamation me-1"></i> Please fix the following issues:</div>
        <ul class="mb-0 ps-3 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
