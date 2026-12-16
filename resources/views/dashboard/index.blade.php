@extends('layouts.app')

@section('title', 'Admin Dashboard - Smart ISP')

@push('styles')
<style>
    .kpi-tile {
        border-radius: 5px;
        color: #ffffff !important;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
        transition: transform 0.15s;
        text-decoration: none !important;
        display: block;
    }
    .kpi-tile:hover {
        transform: translateY(-2px);
        color: #ffffff !important;
    }
    .kpi-tile-body {
        padding: 12px 14px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .kpi-tile-icon {
        font-size: 28px;
        opacity: 0.92;
        line-height: 1;
        min-width: 34px;
        text-align: center;
    }
    .kpi-tile-title {
        font-size: 11.5px;
        font-weight: 500;
        opacity: 0.95;
        line-height: 1.2;
    }
    .kpi-tile-value {
        font-size: 19px;
        font-weight: 700;
        line-height: 1.25;
        margin-top: 2px;
    }
    .kpi-tile-footer {
        background: rgba(0, 0, 0, 0.14);
        font-size: 10px;
        padding: 3px 8px;
        text-align: center;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .tile-blue { background: linear-gradient(135deg, #0088cc 0%, #26c6da 100%); }
    .tile-teal { background: linear-gradient(135deg, #169c9c 0%, #28b899 100%); }
    .tile-purple { background: linear-gradient(135deg, #7952b3 0%, #6495ed 100%); }
    .tile-dark { background: linear-gradient(135deg, #434850 0%, #5c636e 100%); }
    .tile-red { background: linear-gradient(135deg, #c0392b 0%, #a93226 100%); }
    .tile-amber { background: linear-gradient(135deg, #d68910 0%, #b9770e 100%); }
    .dash-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 5px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        padding: 14px;
        height: 100%;
    }
    .dash-panel-title {
        font-size: 13px;
        font-weight: 700;
        color: #1e293b;
        text-align: center;
        margin-bottom: 10px;
    }
    .unpaid-box-header {
        background: #0275b8;
        color: #ffffff;
        font-size: 15px;
        font-weight: 600;
        padding: 10px 16px;
        border-radius: 5px 5px 0 0;
    }
    .table-unpaid thead th {
        background: #16324f !important;
        color: #ffffff !important;
        font-size: 12px;
        text-align: center;
        padding: 8px;
    }
    .table-unpaid tbody td {
        font-size: 12px;
        text-align: center;
        padding: 8px;
    }
</style>
@endpush

@section('content')
@if(!empty($isPopUser) && !empty($popSummary))
    @php $popObj = $popSummary['pop']; @endphp
    <div class="saas-card p-3 mb-3 border-start border-4 border-primary">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold mb-1">
                    <i class="bi bi-diagram-3-fill text-primary me-1"></i>
                    {{ $popObj->name }} ({{ $popObj->code }})
                    <span class="badge bg-info text-dark ms-1">{{ $popObj->pop_type }}</span>
                    @if($popObj->full_permission)
                        <span class="badge bg-success ms-1">Full Permission</span>
                    @endif
                </h5>
                <div class="text-muted small">
                    Tariff: <strong>{{ $popObj->tariff_name ?: 'Default' }}</strong> &bull;
                    Remaining Fund: <strong class="text-success">৳{{ number_format($popSummary['wallet_balance'], 2) }}</strong>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-3 small">
                <div class="px-3 py-2 bg-light rounded border text-center">
                    <div class="text-muted">Monthly Collected</div>
                    <div class="fw-bold fs-6">৳{{ number_format($popSummary['monthly_collected'], 2) }}</div>
                </div>
                <div class="px-3 py-2 bg-primary-subtle rounded border border-primary-subtle text-center">
                    <div class="text-primary-emphasis">Tariff Billed</div>
                    <div class="fw-bold fs-6 text-primary">৳{{ number_format($popSummary['monthly_admin_share'], 2) }}</div>
                </div>
                <div class="px-3 py-2 bg-success-subtle rounded border border-success-subtle text-center">
                    <div class="text-success-emphasis">POP Net Balance</div>
                    <div class="fw-bold fs-6 text-success">৳{{ number_format($popSummary['monthly_pop_share'], 2) }}</div>
                </div>
            </div>
        </div>
    </div>
@endif
@php
    $part1 = [
        ['Total Client', $stats['total_clients'] ?? 0, 'bi-people-fill', 'tile-blue', route('clients.index'), 'All over the number of clients at present'],
        ['Running Clients', $stats['running_clients'] ?? 0, 'bi-person-check-fill', 'tile-teal', route('clients.index', ['status' => 'active']), 'Number of clients without LeftOut status'],
        ['Inactive Clients', $stats['inactive_clients'] ?? 0, 'bi-person-x-fill', 'tile-purple', route('clients.index', ['status' => 'inactive']), 'Number of clients whose status are inactive'],
        ['Waiver Clients', $stats['waiver_clients'] ?? 0, 'bi-person-dash-fill', 'tile-dark', route('clients.index', ['status' => 'waiver']), 'Number of clients those are free/personal'],
        ['New Client', $stats['new_clients'] ?? 0, 'bi-person-plus-fill', 'tile-blue', route('clients.index', ['sort' => 'latest']), 'Monthly number of clients those are new'],
        ['Renewed Clients', $stats['renewed_clients'] ?? 0, 'bi-arrow-repeat', 'tile-teal', route('clients.index', ['status' => 'active']), 'Monthly number of newly renewed clients'],
        ['Deactivated Clients', $stats['deactivated_clients'] ?? 0, 'bi-person-slash', 'tile-purple', route('clients.index', ['status' => 'inactive']), 'Monthly number of newly deactivated clients'],
        ['Left Clients', $stats['left_clients'] ?? 0, 'bi-person-fill-dash', 'tile-dark', route('clients.left'), 'Number of clients those are not exist'],
        ['Billing Clients', $stats['billing_clients'] ?? 0, 'bi-person-lines-fill', 'tile-blue', route('billing.index'), 'Number of clients whom bill generated'],
        ['Paid Clients', $stats['paid_clients'] ?? 0, 'bi-file-earmark-check-fill', 'tile-teal', route('billing.index', ['status' => 'paid']), 'Number of clients those are fully paid'],
        ['Partially Paid', $stats['partially_paid'] ?? 0, 'bi-cash-stack', 'tile-purple', route('billing.index', ['status' => 'partial']), 'Number of clients those are partially paid'],
        ['Unpaid Clients', $stats['unpaid_clients'] ?? 0, 'bi-search', 'tile-dark', route('billing.index', ['status' => 'unpaid']), 'Number of clients those are fully unpaid'],
        ['Online Clients', $stats['online_clients'] ?? 0, 'bi-bar-chart-fill', 'tile-blue', route('mikrotik.connections'), 'Number of clients those are connected'],
        ['Blocked Clients', $stats['blocked_clients'] ?? 0, 'bi-slash-circle-fill', 'tile-teal', route('clients.index', ['status' => 'suspended']), 'Number of clients those are active & disabled'],
        ['Bill Date Expire', $stats['bill_date_expire'] ?? 0, 'bi-calendar-x-fill', 'tile-purple', route('billing.index', ['status' => 'overdue']), 'Number of clients whom billing date expired'],
        ['Unpaid Extension', $stats['unpaid_extension'] ?? 0, 'bi-clock-history', 'tile-dark', route('billing.index', ['status' => 'partial']), 'Clients those are expired but extended'],
        ['Total POPs', $stats['total_pops'] ?? 0, 'bi-diagram-3-fill', 'tile-blue', route('pops.index', ['tab' => 'pop-list']), 'Total number of POPs you have'],
        ['Total POP Clients', $stats['total_pop_clients'] ?? 0, 'bi-people', 'tile-teal', route('pops.index', ['tab' => 'pop-list']), 'Number of exported & unexported POP clients'],
        ['Enabled POP Clients', $stats['enabled_pop_clients'] ?? 0, 'bi-person-check', 'tile-purple', route('pops.index', ['tab' => 'pop-list']), 'Number of exported POP clients those are enabled'],
        ['Disabled POP Clients', $stats['disabled_pop_clients'] ?? 0, 'bi-person-x', 'tile-dark', route('pops.index', ['tab' => 'pop-list']), 'Number of exported POP clients those are disabled'],
    ];

    $part3 = [
        ['Monthly Bill', number_format((float)($stats['monthly_bill'] ?? 0), 0), 'bi-calendar3', 'tile-blue', route('billing.index'), 'Current month total customer monthly bill'],
        ['Collected Bill', number_format((float)($stats['collected_bill'] ?? 0), 0), 'bi-calendar2-check', 'tile-teal', route('billing.payments'), 'Current month total received amount'],
        ['Discount', number_format((float)($stats['discount'] ?? 0), 0), 'bi-tag-fill', 'tile-purple', route('billing.index'), 'Current month total discount amount'],
        ['Total Due', number_format((float)($stats['total_due'] ?? 0), 0), 'bi-file-earmark-medical', 'tile-dark', route('billing.index', ['status' => 'unpaid']), 'Total due bill of client'],
        ['Service Sales Invoice', '0', 'bi-cash-coin', 'tile-blue', route('billing.index'), 'Monthly installation fee & others service sales'],
        ['Product Sales Invoice', '0', 'bi-graph-up-arrow', 'tile-teal', route('billing.index'), 'Current month total product sales'],
        ['Income', number_format((float)($stats['collected_bill'] ?? 0), 0), 'bi-graph-up', 'tile-purple', route('reports.index'), 'Current month total income amount'],
        ['Expense', '0', 'bi-graph-down', 'tile-dark', route('reports.index'), 'Current month total expense amount'],
        ['Credited Amount', '0', 'bi-credit-card', 'tile-blue', route('pops.index', ['tab' => 'pop-funding']), 'Monthly credited amount of POPs'],
        ['POP Fund', '0', 'bi-wallet2', 'tile-teal', route('pops.index', ['tab' => 'pop-funding']), 'Monthly given fund amount to POPs'],
        ['POP Bill', '0', 'bi-receipt', 'tile-purple', route('pops.index', ['tab' => 'pgw-payments']), 'Monthly received amount from POPs'],
        ['Receivable Amount', number_format((float)($stats['total_due'] ?? 0), 0), 'bi-funnel-fill', 'tile-dark', route('pops.index', ['tab' => 'pgw-settlement']), 'Monthly receivable amount from POPs'],
        ['B.Width Provider Bill', '0', 'bi-hdd-network', 'tile-blue', route('reports.index'), 'Monthly paid amount to B.Width providers'],
        ['B.Width Provider Due', '0', 'bi-exclamation-diamond', 'tile-teal', route('reports.index'), 'All over B.Width providers payable due'],
        ['B.Width POP Bill', '0', 'bi-router', 'tile-purple', route('pops.index', ['tab' => 'pop-list']), 'Monthly received amount from B.Width POPs'],
        ['Paid Salary', number_format((float)($stats['paid_salary'] ?? 0), 0), 'bi-person-badge', 'tile-dark', route('employees.index', ['tab' => 'payroll']), 'Current month total paid salary amount'],
        ['SMS Balance', '0', 'bi-envelope-fill', 'tile-blue', route('system.logs'), 'This is your total sms balance amount'],
        ['Purchase Payable Due', '0', 'bi-cart-x', 'tile-teal', route('reports.index'), 'All over inventory purchase payable due'],
        ['Purchase Paid Amount', '0', 'bi-cart-check', 'tile-purple', route('reports.index'), 'Current month total inventory purchase paid amount'],
        ['Cash On Hand', number_format((float)($stats['cash_on_hand'] ?? 0), 0), 'bi-safe-fill', 'tile-dark', route('billing.payments'), 'Current month total CashOnHand amount'],
    ];
@endphp

@php
    $authUser = auth()->user();
@endphp
{{-- Part 1: Summary Tiles --}}
<div class="row g-2 mb-3">
    @foreach ($part1 as $c)
        @if($authUser->hasDashboardCard($c[0]))
            <div class="col-6 col-md-3">
                <a href="{{ $c[4] }}" target="_blank" rel="noopener noreferrer" class="kpi-tile {{ $c[3] }}">
                    <div class="kpi-tile-body">
                        <div class="kpi-tile-icon"><i class="bi {{ $c[2] }}"></i></div>
                        <div class="overflow-hidden">
                            <div class="kpi-tile-title">{{ $c[0] }}</div>
                            <div class="kpi-tile-value">{{ $c[1] }}</div>
                        </div>
                    </div>
                    <div class="kpi-tile-footer">{{ $c[5] }}</div>
                </a>
            </div>
        @endif
    @endforeach
</div>

{{-- Part 2: Donut Charts & Tickets/Tasks --}}
<div class="row g-3 mb-4">
    @if($authUser->hasDashboardCard('ZONE WISE PROBLEM OCCURRENCE'))
        <div class="col-lg-3 col-md-6">
            <div class="dash-panel">
                <div class="dash-panel-title">Zone Wise Problem Occurrence</div>
                <div style="height: 210px;"><canvas id="zoneDonutChart"></canvas></div>
            </div>
        </div>
    @endif
    @if($authUser->hasDashboardCard('SUB-ZONE WISE PROBLEM OCCURRENCE'))
        <div class="col-lg-3 col-md-6">
            <div class="dash-panel">
                <div class="dash-panel-title">Sub-Zone Wise Problem Occurrence</div>
                <div style="height: 210px;"><canvas id="subZoneDonutChart"></canvas></div>
            </div>
        </div>
    @endif
    @if($authUser->hasDashboardCard('PENDING TICKETS') || $authUser->hasDashboardCard('PROCESSING TICKETS') || $authUser->hasDashboardCard('PENDING TASK') || $authUser->hasDashboardCard('PROCESSING TASK'))
        <div class="col-lg-3 col-md-6 d-flex flex-column justify-content-between gap-2">
            @if($authUser->hasDashboardCard('PENDING TICKETS'))
                <a href="{{ route('support.index') }}" target="_blank" rel="noopener noreferrer" class="kpi-tile tile-red">
                    <div class="kpi-tile-body py-2">
                        <div class="kpi-tile-icon fs-4"><i class="bi bi-ticket-detailed-fill"></i></div>
                        <div>
                            <div class="kpi-tile-title">Pending Tickets</div>
                            <div class="kpi-tile-value fs-5">{{ $stats['pending_tickets'] ?? 0 }}</div>
                        </div>
                    </div>
                    <div class="kpi-tile-footer">Number of support tickets that's are pending</div>
                </a>
            @endif
            @if($authUser->hasDashboardCard('PROCESSING TICKETS'))
                <a href="{{ route('support.index') }}" target="_blank" rel="noopener noreferrer" class="kpi-tile tile-amber">
                    <div class="kpi-tile-body py-2">
                        <div class="kpi-tile-icon fs-4"><i class="bi bi-arrow-repeat"></i></div>
                        <div>
                            <div class="kpi-tile-title">Processing Tickets</div>
                            <div class="kpi-tile-value fs-5">{{ $stats['processing_tickets'] ?? 0 }}</div>
                        </div>
                    </div>
                    <div class="kpi-tile-footer">Number of support tickets that's are processing</div>
                </a>
            @endif
            @if($authUser->hasDashboardCard('PENDING TASK'))
                <a href="{{ route('employees.tasks') }}" target="_blank" rel="noopener noreferrer" class="kpi-tile tile-red">
                    <div class="kpi-tile-body py-2">
                        <div class="kpi-tile-icon fs-4"><i class="bi bi-list-task"></i></div>
                        <div>
                            <div class="kpi-tile-title">Pending Task</div>
                            <div class="kpi-tile-value fs-5">{{ $stats['pending_tasks'] ?? 0 }}</div>
                        </div>
                    </div>
                    <div class="kpi-tile-footer">Number of created task that's are pending</div>
                </a>
            @endif
            @if($authUser->hasDashboardCard('PROCESSING TASK'))
                <a href="{{ route('employees.tasks') }}" target="_blank" rel="noopener noreferrer" class="kpi-tile tile-amber">
                    <div class="kpi-tile-body py-2">
                        <div class="kpi-tile-icon fs-4"><i class="bi bi-gear-wide-connected"></i></div>
                        <div>
                            <div class="kpi-tile-title">Processing Task</div>
                            <div class="kpi-tile-value fs-5">{{ $stats['processing_tasks'] ?? 0 }}</div>
                        </div>
                    </div>
                    <div class="kpi-tile-footer">Number of task that's are processing</div>
                </a>
            @endif
        </div>
    @endif
    @if($authUser->hasDashboardCard('MONTHLY PROBLEM OCCURRENCE'))
        <div class="col-lg-3 col-md-6">
            <div class="dash-panel">
                <div class="dash-panel-title">Monthly Problem Occurrence</div>
                <div style="height: 210px;"><canvas id="monthlyProblemDonutChart"></canvas></div>
            </div>
        </div>
    @endif
</div>

{{-- Analytics Bar Charts & Top 20 Unpaid Client --}}
<div class="row g-3 mb-3">
    @if($authUser->hasDashboardCard('MOST PROBLEM SOLVER (QUANTITY)'))
        <div class="col-lg-6">
            <div class="dash-panel">
                <div class="dash-panel-title">Most Problem Solver (Quantity)</div>
                <div style="height: 230px;"><canvas id="problemSolverChart"></canvas></div>
            </div>
        </div>
    @endif
    @if($authUser->hasDashboardCard('MONTHLY NEW CLIENT'))
        <div class="col-lg-6">
            <div class="dash-panel">
                <div class="dash-panel-title">Monthly New Client</div>
                <div style="height: 230px;"><canvas id="monthlyNewClientChart"></canvas></div>
            </div>
        </div>
    @endif
</div>

<div class="row g-3 mb-4">
    @if($authUser->hasDashboardCard('COMPANY PERFORMANCE (ACTIVE CLIENT)'))
        <div class="col-lg-6">
            <div class="dash-panel">
                <div class="dash-panel-title">Company Performance (Active Client)</div>
                <div style="height: 260px;"><canvas id="companyPerformanceChart"></canvas></div>
            </div>
        </div>
    @endif
    @if($authUser->hasDashboardCard('TOP 20 UNPAID CLIENT'))
        <div class="col-lg-6">
            <div class="bg-white rounded shadow-sm border overflow-hidden h-100">
                <div class="unpaid-box-header">TOP 20 UNPAID CLIENT</div>
            <div class="table-responsive" style="max-height: 270px; overflow-y: auto;">
                <table class="table table-bordered table-hover table-unpaid mb-0">
                    <thead>
                        <tr>
                            <th>User Name</th>
                            <th>Mobile</th>
                            <th>Bill Amount</th>
                            <th>Due Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topUnpaidClients as $uClient)
                            <tr>
                                <td class="fw-medium">
                                    <a href="{{ route('clients.show', $uClient) }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none text-dark">
                                        {{ $uClient->pppoe_username ?: $uClient->name }}
                                    </a>
                                </td>
                                <td>{{ $uClient->phone ?: '-' }}</td>
                                <td>{{ number_format((float) $uClient->monthly_fee, 2) }}</td>
                                <td class="fw-bold text-danger">{{ number_format((float) $uClient->total_due_sum, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-4 text-muted">No unpaid clients found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>

{{-- Part 3: 20 Financial Tiles --}}
<div class="row g-2 mb-3">
    @foreach ($part3 as $f)
        @if($authUser->hasDashboardCard($f[0]))
            <div class="col-6 col-md-3">
                <a href="{{ $f[4] }}" target="_blank" rel="noopener noreferrer" class="kpi-tile {{ $f[3] }}">
                    <div class="kpi-tile-body">
                        <div class="kpi-tile-icon"><i class="bi {{ $f[2] }}"></i></div>
                        <div class="overflow-hidden">
                            <div class="kpi-tile-title">{{ $f[0] }}</div>
                            <div class="kpi-tile-value">{{ $f[1] }}</div>
                        </div>
                    </div>
                    <div class="kpi-tile-footer">{{ $f[5] }}</div>
                </a>
            </div>
        @endif
    @endforeach
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.isp-content a.kpi-tile, .table-unpaid a').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            window.open(this.href, '_blank', 'noopener,noreferrer');
        });
    });

    if (typeof Chart === 'undefined') return;
    const c12 = ['#0095ff','#17c3b2','#ffca3a','#ff8c24','#ff3b6b','#a5a5af','#7b2cbf','#2ec46b','#38b2ac','#3dd5b0','#9d65c9','#c8550a'];
    const donutOpt = { responsive: true, maintainAspectRatio: false, cutout: '55%', plugins: { legend: { position: 'right', labels: { boxWidth: 10, font: { size: 10 } } } } };
    const makeChart = (id, cfg) => { const el = document.getElementById(id); if (el) new Chart(el, cfg); };

    makeChart('zoneDonutChart', { type: 'doughnut', data: { labels: @json($zoneLabels), datasets: [{ data: @json($zoneData), backgroundColor: ['#0095ff','#26c6da','#f59e0b','#8b5cf6'] }] }, options: donutOpt });
    makeChart('subZoneDonutChart', { type: 'doughnut', data: { labels: @json($subZoneLabels), datasets: [{ data: @json($subZoneData), backgroundColor: ['#0095ff','#26c6da','#ffca3a'] }] }, options: donutOpt });
    makeChart('monthlyProblemDonutChart', { type: 'doughnut', data: { labels: @json($problemLabels), datasets: [{ data: @json($problemData), backgroundColor: ['#0095ff','#26c6da','#ef4444'] }] }, options: donutOpt });
    makeChart('problemSolverChart', { type: 'bar', data: { labels: @json($solverLabels), datasets: [{ label: 'Solved Tasks', data: @json($solverData), backgroundColor: '#0095ff' }] }, options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, scales: { x: { beginAtZero: true } } } });
    makeChart('monthlyNewClientChart', { type: 'bar', data: { labels: @json($months12), datasets: [{ label: 'New Clients', data: @json($monthlyNewClients12), backgroundColor: c12 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } } });
    makeChart('companyPerformanceChart', { type: 'bar', data: { labels: @json($months12), datasets: [{ label: 'Active Clients', data: @json($companyPerf12), backgroundColor: ['#2ec46b','#2ec46b','#ffca3a','#9d65c9','#26c6da','#9d65c9','#26c6da','#2ec46b','#ff3b6b','#7b2cbf','#26c6da','#2ec46b'] }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } } });
});
</script>
@endpush
