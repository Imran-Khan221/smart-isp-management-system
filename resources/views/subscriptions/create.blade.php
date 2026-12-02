@extends('layouts.app')

@section('title', 'Assign Subscription - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Subscriptions' => route('subscriptions.index'), 'Assign Subscription' => null]" />

<div class="saas-card" style="max-width: 720px;">
    <div class="saas-card-header">
        <h5 class="fw-bold mb-0"><i class="bi bi-arrow-repeat text-primary me-2"></i>Assign / Upgrade / Downgrade Subscription</h5>
    </div>
    <form action="{{ route('subscriptions.store') }}" method="POST" class="p-4">
        @csrf
        @if($selectedClient?->activeSubscription)
            <div class="alert alert-info small py-2 mb-3">
                Current Active Plan: <strong>{{ $selectedClient->activeSubscription->package?->name }}</strong>
                (৳{{ number_format((float) $selectedClient->activeSubscription->agreed_price, 2) }}/mo, expires {{ $selectedClient->activeSubscription->expiry_date->format('d M Y') }}).
                Selecting a higher or lower tier automatically records an <strong>Upgrade</strong> or <strong>Downgrade</strong>.
            </div>
        @endif
        <div class="row g-3 small">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Select Client *</label>
                <select name="client_id" id="subClientSelect" class="form-select" required>
                    <option value="">Choose client...</option>
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}" data-current-price="{{ $c->activeSubscription?->agreed_price ?? '' }}" @selected(old('client_id', $selectedClientId) == $c->id)>{{ $c->customer_id }} - {{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Select Package *</label>
                <select name="package_id" id="subPkgSelect" class="form-select" required>
                    <option value="" data-price="">Choose package...</option>
                    @foreach($packages as $p)
                        <option value="{{ $p->id }}" data-price="{{ $p->monthly_price }}" @selected(old('package_id') == $p->id)>{{ $p->name }} ({{ $p->speedLabel() }}) - ৳{{ $p->monthly_price }}</option>
                    @endforeach
                </select>
                <div id="tierChangeHint" class="mt-1 small"></div>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Billing Cycle</label>
                <select name="billing_cycle" class="form-select">
                    <option value="monthly">Monthly</option>
                    <option value="quarterly">Quarterly</option>
                    <option value="yearly">Yearly</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Start Date</label>
                <input type="date" name="start_date" class="form-control" value="{{ old('start_date', now()->toDateString()) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Expiry Date (Optional)</label>
                <input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Agreed Price (৳)</label>
                <input type="number" step="0.01" name="agreed_price" id="subPriceInput" class="form-control" value="{{ old('agreed_price') }}" placeholder="Auto from package">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Notes</label>
                <textarea name="notes" rows="2" class="form-control" placeholder="Reason for upgrade, downgrade, or renewal">{{ old('notes') }}</textarea>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-navy">Save Subscription</button>
            <a href="{{ route('subscriptions.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function updateTierHint() {
    const clientSel = document.getElementById('subClientSelect');
    const pkgSel = document.getElementById('subPkgSelect');
    const hint = document.getElementById('tierChangeHint');
    if (!clientSel || !pkgSel || !hint) return;
    const currentPrice = parseFloat(clientSel.options[clientSel.selectedIndex]?.dataset?.currentPrice || '');
    const newPrice = parseFloat(pkgSel.options[pkgSel.selectedIndex]?.dataset?.price || '');
    if (isNaN(currentPrice) || isNaN(newPrice)) { hint.innerHTML = ''; return; }
    if (newPrice > currentPrice) hint.innerHTML = '<span class="badge bg-success-subtle text-success">Package Upgrade (+৳' + (newPrice - currentPrice).toFixed(2) + ')</span>';
    else if (newPrice < currentPrice) hint.innerHTML = '<span class="badge bg-warning-subtle text-warning-emphasis">Package Downgrade (-৳' + (currentPrice - newPrice).toFixed(2) + ')</span>';
    else hint.innerHTML = '<span class="badge bg-secondary-subtle text-secondary">Same Price Tier</span>';
}
document.getElementById('subClientSelect')?.addEventListener('change', updateTierHint);
document.getElementById('subPkgSelect')?.addEventListener('change', function () {
    const p = this.options[this.selectedIndex]?.dataset?.price;
    if (p) document.getElementById('subPriceInput').value = p;
    updateTierHint();
});
updateTierHint();
</script>
@endpush
