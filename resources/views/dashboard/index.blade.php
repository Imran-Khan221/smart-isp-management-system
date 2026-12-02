@extends('layouts.app')

@section('title', 'Admin Dashboard - Smart ISP Management System')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-0 text-dark">Operations Dashboard</h4>
        <div class="text-muted small">Real-time ISP subscribers, billing collection, network health &amp; support overview</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if(auth()->user()->hasPermission('clients.manage'))
            <a href="{{ route('clients.create') }}" class="btn btn-navy btn-sm"><i class="bi bi-person-plus me-1"></i>Add Client</a>
        @endif
        @if(auth()->user()->hasPermission('invoices.manage'))
            <form action="{{ route('billing.generateMonthly') }}" method="POST" class="d-inline" data-confirm="Generate monthly invoices for {{ now()->format('F Y') }} active subscriptions?">
                @csrf
                <input type="hidden" name="billing_month" value="{{ now()->format('Y-m') }}">
                <button type="submit" class="btn btn-outline-primary btn-sm"><i class="bi bi-receipt me-1"></i>Generate {{ now()->format('M') }} Bills</button>
            </form>
        @endif
        @if(auth()->user()->hasPermission('payments.record'))
            <a href="{{ route('billing.payments') }}" class="btn btn-success btn-sm"><i class="bi bi-cash-coin me-1"></i>Collect Payment</a>
        @endif
    </div>
</div>

{{-- Primary Client & Financial KPI Cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-3">
        <x-stat-card title="Total Clients" :value="$stats['total_clients']" subtitle="Active & non-left accounts" icon="bi-people-fill" variant="cyan" :href="route('clients.index')" />
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <x-stat-card title="Running Clients" :value="$stats['running_clients']" subtitle="Currently active subscribers" icon="bi-person-check-fill" variant="emerald" :href="route('clients.index', ['status' => 'active'])" />
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <x-stat-card title="Inactive / Suspended" :value="$stats['inactive_clients']" subtitle="Temporarily paused accounts" icon="bi-person-x-fill" variant="purple" :href="route('clients.index', ['status' => 'inactive'])" />
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <x-stat-card title="Waiver Clients" :value="$stats['waiver_clients']" subtitle="Complimentary / free connections" icon="bi-gift-fill" variant="slate" />
    </div>

    <div class="col-6 col-md-4 col-xl-3">
        <x-stat-card title="New Clients (This Month)" :value="$stats['new_clients']" subtitle="Pending requests: {{ $stats['pending_requests'] }}" icon="bi-person-plus-fill" variant="blue" :href="route('requests.index')" />
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <x-stat-card title="Left Clients" :value="$stats['left_clients']" subtitle="Archived / discontinued" icon="bi-person-dash-fill" variant="slate" :href="route('clients.left')" />
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <x-stat-card title="Monthly Revenue" :value="'৳' . number_format($stats['monthly_revenue'], 0)" subtitle="Today's collection: ৳{{ number_format($stats['todays_collection'], 0) }}" icon="bi-currency-exchange" variant="emerald" :href="route('billing.payments')" />
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <x-stat-card title="Pending Bills" :value="'৳' . number_format($stats['pending_bills_amount'], 0)" subtitle="{{ $stats['pending_bills_count'] }} unpaid / overdue invoices" icon="bi-exclamation-circle-fill" variant="amber" :href="route('billing.index', ['status' => 'unpaid'])" />
    </div>
</div>

{{-- Secondary Operational Metrics --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="saas-card p-3 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold">Open Support Tickets</div>
                <div class="fs-4 fw-bold text-dark">{{ $stats['open_tickets'] }}</div>
            </div>
            <a href="{{ route('support.index') }}" class="btn btn-light btn-sm border">Manage <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
    </div>
    <div class="col-md-4">
        <div class="saas-card p-3 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold">Active Packages</div>
                <div class="fs-4 fw-bold text-dark">{{ $stats['active_packages'] }}</div>
            </div>
            <a href="{{ route('packages.index') }}" class="btn btn-light btn-sm border">View Plans <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
    </div>
    <div class="col-md-4">
        <div class="saas-card p-3 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold">Active Employees</div>
                <div class="fs-4 fw-bold text-dark">{{ $stats['total_employees'] }}</div>
            </div>
            <a href="{{ route('employees.index') }}" class="btn btn-light btn-sm border">HR Roster <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
    </div>
</div>

{{-- Charts Row --}}
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Monthly Billed vs. Collected Revenue (BDT ৳)</h6>
                <span class="badge bg-light text-dark border">Last 6 Months</span>
            </div>
            <div class="p-3" style="height: 290px;">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-pie-chart-fill text-success me-2"></i>Active vs. Inactive Clients</h6>
            </div>
            <div class="p-3 d-flex align-items-center justify-content-center" style="height: 290px;">
                <canvas id="clientStatusChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-graph-up-arrow text-info me-2"></i>Customer Growth Trend</h6>
            </div>
            <div class="p-3" style="height: 240px;">
                <canvas id="growthChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-wallet-fill text-purple me-2"></i>Payment Collection by Method</h6>
            </div>
            <div class="p-3" style="height: 240px;">
                <canvas id="paymentMethodChart"></canvas>
            </div>
        </div>
    </div>
</div>

{{-- Operational Tables & Server Status --}}
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-cash-stack text-success me-2"></i>Recent Payments</h6>
                <a href="{{ route('billing.payments') }}" class="small text-decoration-none">All Payments</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Receipt</th>
                            <th>Client</th>
                            <th>Method</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentPayments as $payment)
                            <tr>
                                <td><a href="{{ route('billing.receipt', $payment) }}" class="fw-semibold text-decoration-none">{{ $payment->receipt_number }}</a></td>
                                <td>{{ $payment->client?->name }}</td>
                                <td><span class="badge bg-light text-dark border text-uppercase">{{ $payment->payment_method }}</span></td>
                                <td class="text-end fw-bold text-success">৳{{ number_format((float) $payment->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">No payments recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-person-lines-fill text-primary me-2"></i>Recent Customers</h6>
                <a href="{{ route('clients.index') }}" class="small text-decoration-none">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Package</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentClients as $client)
                            <tr>
                                <td><a href="{{ route('clients.show', $client) }}" class="fw-semibold text-decoration-none">{{ $client->customer_id }}</a></td>
                                <td>{{ $client->name }}</td>
                                <td>{{ $client->package?->name ?? '-' }}</td>
                                <td><x-status-badge :status="$client->status" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">No customers found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-router-fill text-info me-2"></i>MikroTik Server Status</h6>
                <a href="{{ route('mikrotik.index') }}" class="small text-decoration-none">Manage</a>
            </div>
            <div class="p-3 d-flex flex-column gap-2">
                @forelse($servers as $srv)
                    <div class="p-2 border rounded d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold small">{{ $srv->name }} <span class="text-muted">({{ $srv->host }})</span></div>
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $srv->pop?->name ?? 'Core' }} &bull; {{ $srv->clients_count }} clients &bull; Mode: {{ strtoupper($srv->mode) }}</div>
                        </div>
                        <x-status-badge :status="$srv->connection_status" />
                    </div>
                @empty
                    <div class="text-muted small text-center py-3">No routers registered.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-headset text-warning me-2"></i>Recent Support Tickets</h6>
                <a href="{{ route('support.index') }}" class="small text-decoration-none">All Tickets</a>
            </div>
            <div class="list-group list-group-flush small">
                @forelse($recentTickets as $ticket)
                    <a href="{{ route('support.show', $ticket) }}" class="list-group-item list-group-item-action">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-semibold text-primary">{{ $ticket->ticket_number }}</span>
                            <x-status-badge :status="$ticket->status" />
                        </div>
                        <div class="text-truncate text-dark fw-medium">{{ $ticket->subject }}</div>
                        <div class="text-muted" style="font-size: 0.74rem;">{{ $ticket->client?->name }} &bull; {{ ucfirst($ticket->priority) }}</div>
                    </a>
                @empty
                    <div class="p-3 text-center text-muted">No support tickets.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-3">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-activity text-secondary me-2"></i>Recent Activities</h6>
            </div>
            <div class="p-3 d-flex flex-column gap-2 small">
                @forelse($recentActivities as $act)
                    <div class="border-start border-2 border-primary ps-2">
                        <div class="fw-medium text-dark" style="font-size: 0.78rem;">{{ \Illuminate\Support\Str::limit($act->description, 65) }}</div>
                        <div class="text-muted" style="font-size: 0.7rem;">{{ $act->user?->name ?? 'System' }} &bull; {{ $act->created_at->diffForHumans() }}</div>
                    </div>
                @empty
                    <div class="text-muted text-center py-3">No activity recorded.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const labels = @json($monthLabels);
    const revData = @json($revenueSeries);
    const billedData = @json($billedSeries);
    const growthData = @json($clientGrowthSeries);
    const statusObj = @json($clientStatusBreakdown);
    const methodObj = @json($paymentMethods);

    new Chart(document.getElementById('revenueChart'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                { label: 'Billed (৳)', data: billedData, backgroundColor: 'rgba(15, 41, 66, 0.25)', borderColor: '#0f2942', borderWidth: 1, borderRadius: 6 },
                { label: 'Collected (৳)', data: revData, backgroundColor: '#10b981', borderRadius: 6 }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top' } } }
    });

    new Chart(document.getElementById('clientStatusChart'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(statusObj),
            datasets: [{
                data: Object.values(statusObj),
                backgroundColor: ['#10b981', '#64748b', '#ef4444', '#f59e0b', '#94a3b8']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, cutout: '64%' }
    });

    new Chart(document.getElementById('growthChart'), {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Active Subscriber Base',
                data: growthData,
                borderColor: '#0ea5e9',
                backgroundColor: 'rgba(14, 165, 233, 0.14)',
                fill: true,
                tension: 0.35
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    new Chart(document.getElementById('paymentMethodChart'), {
        type: 'bar',
        data: {
            labels: Object.keys(methodObj).map(m => m.toUpperCase()),
            datasets: [{
                label: 'Collection (৳)',
                data: Object.values(methodObj),
                backgroundColor: ['#0f2942', '#e11d48', '#f97316', '#2563eb', '#8b5cf6'],
                borderRadius: 6
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });
});
</script>
@endpush
