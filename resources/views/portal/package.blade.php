@extends('layouts.portal')

@section('title', 'Package & Subscription - Customer Portal')

@section('content')
<x-breadcrumbs :items="['Package & Plan' => null]" />

<div class="saas-card p-4 mb-4">
    <h5 class="fw-bold mb-1">{{ $client->package?->name ?? 'No Active Package' }}</h5>
    @if($client->package)
        <div class="text-primary fw-bold fs-4 mb-2">৳{{ number_format((float) $client->monthly_fee, 2) }} / month</div>
        <div class="small text-muted mb-2">Speed: {{ $client->package->speedLabel() }} &bull; Connection: {{ $client->connection_type }}</div>
        <p class="small mb-0">{{ $client->package->description }}</p>
    @endif
</div>

<div class="saas-card">
    <div class="saas-card-header"><h6 class="fw-bold mb-0">Subscription History</h6></div>
    <div class="table-responsive">
        <table class="table table-hover small mb-0">
            <thead><tr><th>Package</th><th>Cycle</th><th>Price</th><th>Start Date</th><th>Expiry Date</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($client->subscriptions as $sub)
                    <tr>
                        <td class="fw-semibold">{{ $sub->package?->name }}</td>
                        <td class="text-capitalize">{{ $sub->billing_cycle }}</td>
                        <td>৳{{ number_format((float) $sub->agreed_price, 2) }}</td>
                        <td>{{ $sub->start_date->format('d M Y') }}</td>
                        <td>{{ $sub->expiry_date->format('d M Y') }}</td>
                        <td><x-status-badge :status="$sub->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No subscriptions found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
