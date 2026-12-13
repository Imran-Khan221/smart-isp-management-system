@extends('layouts.app')

@section('title', 'Admin Dashboard - Smart ISP Management System')

@push('styles')
<style>
    .kpi-tile {
        border-radius: 5px;
        color: #ffffff;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
        transition: transform 0.15s;
        text-decoration: none;
        display: block;
    }
    .kpi-tile:hover {
        transform: translateY(-2px);
        color: #ffffff;
    }
    .kpi-tile-body {
        padding: 12px 14px;
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .kpi-tile-icon {
        font-size: 32px;
        opacity: 0.92;
        line-height: 1;
        min-width: 38px;
        text-align: center;
    }
    .kpi-tile-title {
        font-size: 11.5px;
        font-weight: 500;
        opacity: 0.95;
        line-height: 1.2;
    }
    .kpi-tile-value {
        font-size: 20px;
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
        background-color: #0275b8;
        color: #ffffff;
        font-size: 16px;
        font-weight: 600;
        padding: 10px 16px;
        border-radius: 5px 5px 0 0;
        text-transform: uppercase;
    }
    .table-unpaid thead th {
        background-color: #16324f !important;
        color: #ffffff !important;
        font-size: 12px;
        font-weight: 600;
        text-align: center;
        padding: 9px 8px;
    }
    .table-unpaid tbody td {
        font-size: 12px;
        text-align: center;
        padding: 8px;
    }
</style>
@endpush

@section('content')
@php
    $part1Cards = [
        // Row 1
        ['title' => 'Total Client', 'val' => $stats['total_clients'], 'sub' => 'All over the number of clients at present', 'icon' => 'bi-people-fill', 'bg' => 'tile-blue', 'url' => route('clients.index')],
        ['title' => 'Running Clients', 'val' => $stats['running_clients'], 'sub' => 'Number of clients without LeftOut status', 'icon' => 'bi-person-check-fill', 'bg' => 'tile-teal', 'url' => route('clients.index')],
        ['title' => 'Inactive Clients', 'val' => $stats['inactive_clients'], 'sub' => 'Number of clients whose status are inactive', 'icon' => 'bi-person-x-fill', 'bg' => 'tile-purple', 'url' => route('clients.index', ['status' => 'inactive'])],
        ['title' => 'Waiver Clients', 'val' => $stats['waiver_clients'], 'sub' => 'Number of clients those are free/personal', 'icon' => 'bi-person-dash-fill', 'bg' => 'tile-dark', 'url' => route('clients.index', ['status' => 'waiver'])],
        // Row 2
        ['title' => 'New Client', 'val' => $stats['new_clients'], 'sub' => 'Monthly number of clients those are new', 'icon' => 'bi-person-plus-fill', 'bg' => 'tile-blue', 'url' => route('clients.index')],
        ['title' => 'Renewed Clients', 'val' => $stats['renewed_clients'], 'sub' => 'Monthly number of newly renewed clients', 'icon' => 'bi-arrow-repeat', 'bg' => 'tile-teal', 'url' => route('clients.index')],
        ['title' => 'Deactivated Clients', 'val' => $stats['deactivated_clients'], 'sub' => 'Monthly number of newly deactivated clients', 'icon' => 'bi-person-slash', 'bg' => 'tile-purple', 'url' => route('clients.index', ['status' => 'inactive'])],
        ['title' => 'Left Clients', 'val' => $stats['left_clients'], 'sub' => 'Number of clients those are not exist', 'icon' => 'bi-person-fill-dash', 'bg' => 'tile-dark', 'url' => route('clients.left')],
        // Row 3
        ['title' => 'Billing Clients', 'val' => $stats['billing_clients'], 'sub' => 'Number of clients whom bill generated', 'icon' => 'bi-person-lines-fill', 'bg' => 'tile-blue', 'url' => route('billing.index')],
        ['title' => 'Paid Clients', 'val' => $stats['paid_clients'], 'sub' => 'Number of clients those are fully paid', 'icon' => 'bi-file-earmark-check-fill', 'bg' => 'tile-teal', 'url' => route('billing.index', ['status' => 'paid'])],
        ['title' => 'Partially Paid', 'val' => $stats['partially_paid'], 'sub' => 'Number of clients those are partially paid', 'icon' => 'bi-cash-stack', 'bg' => 'tile-purple', 'url' => route('billing.index', ['status' => 'partial'])],
        ['title' => 'Unpaid Clients', 'val' => $stats['unpaid_clients'], 'sub' => 'Number of clients those are fully unpaid', 'icon' => 'bi-search', 'bg' => 'tile-dark', 'url' => route('billing.index', ['status' => 'unpaid'])],
        // Row 4
        ['title' => 'Online Clients', 'val' => $stats['online_clients'], 'sub' => 'Number of clients those are connected', 'icon' => 'bi-bar-chart-fill', 'bg' => 'tile-blue', 'url' => route('mikrotik.connections')],
        ['title' => 'Blocked Clients', 'val' => $stats['blocked_clients'], 'sub' => 'Number of clients those are active & disabled', 'icon' => 'bi-slash-circle-fill', 'bg' => 'tile-teal', 'url' => route('clients.index', ['status' => 'suspended'])],
        ['title' => 'Bill Date Expire', 'val' => $stats['bill_date_expire'], 'sub' => 'Number of clients whom billing date expired', 'icon' => 'bi-calendar-x-fill', 'bg' => 'tile-purple', 'url' => route('billing.index', ['status' => 'overdue'])],
        ['title' => 'Unpaid Extension', 'val' => $stats['unpaid_extension'], 'sub' => 'Clients those are expired but extended', 'icon' => 'bi-clock-history', 'bg' => 'tile-dark', 'url' => route('billing.index')],
        // Row 5
        ['title' => 'Total POPs', 'val' => $stats['total_pops'], 'sub' => 'Total number of POPs you have', 'icon' => 'bi-diagram-3-fill', 'bg' => 'tile-blue', 'url' => route('pops.index')],
        ['title' => 'Total POP Clients', 'val' => $stats['total_pop_clients'], 'sub' => 'Number of exported & unexported POP clients', 'icon' => 'bi-people', 'bg' => 'tile-teal', 'url' => route('pops.index')],
        ['title' => 'Enabled POP Clients', 'val' => $stats['enabled_pop_clients'], 'sub' => 'Number of exported POP clients those are enabled', 'icon' => 'bi-person-check', 'bg' => 'tile-purple', 'url' => route('pops.index')],
        ['title' => 'Disabled POP Clients', 'val' => $stats['disabled_pop_clients'], 'sub' => 'Number of exported POP clients those are disabled', 'icon' => 'bi-person-x', 'bg' => 'tile-dark', 'url' => route('pops.index')],
    ];

    $part3Cards = [
        // Row 1
        ['title' => 'Monthly Bill', 'val' => number_format($stats['monthly_bill'], 0), 'sub' => 'Current month total customer monthly bill', 'icon' => 'bi-calendar3', 'bg' => 'tile-blue', 'url' => route('billing.index')],
        ['title' => 'Collected Bill', 'val' => number_format($stats['collected_bill'], 0), 'sub' => 'Current month total received amount', 'icon' => 'bi-calendar2-check', 'bg' => 'tile-teal', 'url' => route('billing.payments')],
        ['title' => 'Discount', 'val' => number_format($stats['discount'], 0), 'sub' => 'Current month total discount amount', 'icon' => 'bi-tag-fill', 'bg' => 'tile-purple', 'url' => route('billing.index')],
        ['title' => 'Total Due', 'val' => number_format($stats['total_due'], 0), 'sub' => 'Total due bill of client', 'icon' => 'bi-file-earmark-medical', 'bg' => 'tile-dark', 'url' => route('billing.index', ['status' => 'unpaid'])],
        // Row 2
        ['title' => 'Service Sales Invoice', 'val' => '0', 'sub' => 'Monthly installation fee & others service sales', 'icon' => 'bi-cash-coin', 'bg' => 'tile-blue', 'url' => route('billing.index')],
        ['title' => 'Product Sales Invoice', 'val' => '0', 'sub' => 'Current month total product sales', 'icon' => 'bi-graph-up-arrow', 'bg' => 'tile-teal', 'url' => route('billing.index')],
        ['title' => 'Income', 'val' => number_format($stats['collected_bill'], 0), 'sub' => 'Current month total income amount', 'icon' => 'bi-graph-up', 'bg' => 'tile-purple', 'url' => route('reports.index')],
        ['title' => 'Expense', 'val' => '0', 'sub' => 'Current month total expense amount', 'icon' => 'bi-graph-down', 'bg' => 'tile-dark', 'url' => route('reports.index')],
        // Row 3
        ['title' => 'Credited Amount', 'val' => '0', 'sub' => 'Monthly credited amount of POPs', 'icon' => 'bi-credit-card', 'bg' => 'tile-blue', 'url' => route('pops.index')],
        ['title' => 'POP Fund', 'val' => '0', 'sub' => 'Monthly given fund amount to POPs', 'icon' => 'bi-wallet2', 'bg' => 'tile-teal', 'url' => route('pops.index')],
        ['title' => 'POP Bill', 'val' => '0', 'sub' => 'Monthly received amount from POPs', 'icon' => 'bi-receipt', 'bg' => 'tile-purple', 'url' => route('pops.index')],
        ['title' => 'Receivable Amount', 'val' => number_format($stats['total_due'], 0), 'sub' => 'Monthly receivable amount from POPs', 'icon' => 'bi-funnel-fill', 'bg' => 'tile-dark', 'url' => route('pops.index')],
        // Row 4
        ['title' => 'B.Width Provider Bill', 'val' => '0', 'sub' => 'Monthly paid amount to B.Width providers', 'icon' => 'bi-hdd-network', 'bg' => 'tile-blue', 'url' => route('reports.index')],
        ['title' => 'B.Width Provider Due', 'val' => '0', 'sub' => 'All over B.Width providers payable due', 'icon' => 'bi-exclamation-diamond', 'bg' => 'tile-teal', 'url' => route('reports.index')],
        ['title' => 'B.Width POP Bill', 'val' => '0', 'sub' => 'Monthly received amount from B.Width POPs', 'icon' => 'bi-router', 'bg' => 'tile-purple', 'url' => route('reports.index')],
        ['title' => 'Paid Salary', 'val' => number_format($stats['paid_salary'], 0), 'sub' => 'Current month total paid salary amount', 'icon' => 'bi-person-badge', 'bg' => 'tile-dark', 'url' => route('employees.index', ['tab' => 'payroll'])],
        // Row 5
        ['title' => 'SMS Balance', 'val' => '2131.5', 'sub' => 'This is your total sms balance amount', 'icon' => 'bi-envelope-fill', 'bg' => 'tile-blue', 'url' => route('system.settings')],
        ['title' => 'Purchase Payable Due', 'val' => '0', 'sub' => 'All over inventory purchase payable due', 'icon' => 'bi-cart-x', 'bg' => 'tile-teal', 'url' => route('reports.index')],
        ['title' => 'Purchase Paid Amount', 'val' => '0', 'sub' => 'Current month total inventory purchase paid amount', 'icon' => 'bi-cart-check', 'bg' => 'tile-purple', 'url' => route('reports.index')],
        ['title' => 'Cash On Hand', 'val' => number_format($stats['cash_on_hand'], 0), 'sub' => 'Current month total CashOnHand amount', 'icon' => 'bi-safe-fill', 'bg' => 'tile-dark', 'url' => route('billing.payments')],
    ];
@endphp

{{-- =====================================================================
     PART 1: 20 Client/POP Summary Cards + Donut Charts & Ticket/Task Cards
     ===================================================================== --}}
<div class="row g-2 mb-3">
    @php
        foreach ($part1Cards as $c) {
            echo '<div class="col-6 col-md-3">';
            echo '<a href="'.$c['url'].'" class="kpi-tile '.$c['bg'].'">';
            echo '<div class="kpi-tile-body">';
            echo '<div class="kpi-tile-icon"><i class="bi '.$c['icon'].'"></i></div>';
            echo '<div class="overflow-hidden">';
            echo '<div class="kpi-tile-title">'.e($c['title']).'</div>';
            echo '<div class="kpi-tile-value">'.e($c['val']).'</div>';
            echo '</div></div>';
            echo '<div class="kpi-tile-footer">'.e($c['sub']).'</div>';
            echo '</a></div>';
        }
    @endphp
</div>

{{-- Donut Charts & Ticket/Task Row --}}
<div class="row g-3 mb-4">
    <div class="col-lg-3 col-md-6">
        <div class="dash-panel">
            <div class="dash-panel-title">Zone Wise Problem Occurrence</div>
            <div style="height: 210px;"><canvas id="zoneDonutChart"></canvas></div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="dash-panel">
            <div class="dash-panel-title">Sub-Zone Wise Problem Occurrence</div>
            <div style="height: 210px;"><canvas id="subZoneDonutChart"></canvas></div>
        </div>
    </div>

    {{-- Center 4 Ticket & Task Cards --}}
    <div class="col-lg-3 col-md-6 d-flex flex-column justify-content-between gap-2">
        <a href="{{ route('support.index') }}" class="kpi-tile tile-red">
            <div class="kpi-tile-body py-2">
                <div class="kpi-tile-icon fs-4"><i class="bi bi-ticket-detailed-fill"></i></div>
                <div>
                    <div class="kpi-tile-title">Pending Tickets</div>
                    <div class="kpi-tile-value fs-5">{{ $stats['pending_tickets'] }}</div>
                </div>
            </div>
            <div class="kpi-tile-footer">Number of support tickets that's are pending</div>
        </a>

        <a href="{{ route('support.index') }}" class="kpi-tile tile-amber">
            <div class="kpi-tile-body py-2">
                <div class="kpi-tile-icon fs-4"><i class="bi bi-arrow-repeat"></i></div>
                <div>
                    <div class="kpi-tile-title">Processing Tickets</div>
                    <div class="kpi-tile-value fs-5">{{ $stats['processing_tickets'] }}</div>
                </div>
            </div>
            <div class="kpi-tile-footer">Number of support tickets that's are processing</div>
        </a>

        <a href="{{ route('employees.tasks') }}" class="kpi-tile tile-red">
            <div class="kpi-tile-body py-2">
                <div class="kpi-tile-icon fs-4"><i class="bi bi-list-task"></i></div>
                <div>
                    <div class="kpi-tile-title">Pending Task</div>
                    <div class="kpi-tile-value fs-5">{{ $stats['pending_tasks'] }}</div>
                </div>
            </div>
            <div class="kpi-tile-footer">Number of created task that's are pending</div>
        </a>

        <a href="{{ route('employees.tasks') }}" class="kpi-tile tile-amber">
            <div class="kpi-tile-body py-2">
                <div class="kpi-tile-icon fs-4"><i class="bi bi-gear-wide-connected"></i></div>
                <div>
                    <div class="kpi-tile-title">Processing Task</div>
                    <div class="kpi-tile-value fs-5">{{ $stats['processing_tasks'] }}</div>
                </div>
            </div>
            <div class="kpi-tile-footer">Number of task that's are processing</div>
        </a>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="dash-panel">
            <div class="dash-panel-title">Monthly Problem Occurrence</div>
            <div style="height: 210px;"><canvas id="monthlyProblemDonutChart"></canvas></div>
        </div>
    </div>
</div>

{{-- =====================================================================
     PART 2: Analytics Bar Charts & TOP 20 UNPAID CLIENT Table
     ===================================================================== --}}
<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="dash-panel">
            <div class="dash-panel-title">Most Problem Solver (Quantity)</div>
            <div style="height: 230px;"><canvas id="problemSolverChart"></canvas></div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="dash-panel">
            <div class="dash-panel-title">Monthly New Client</div>
            <div style="height: 230px;"><canvas id="monthlyNewClientChart"></canvas></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="dash-panel">
            <div class="dash-panel-title">Company Performance (Active Client)</div>
            <div style="height: 260px;"><canvas id="companyPerformanceChart"></canvas></div>
        </div>
    </div>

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
                        @forelse($topUnpaidClients as $uClient)
                            <tr>
                                <td class="fw-medium">{{ $uClient->pppoe_username ?: $uClient->name }}</td>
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
</div>

{{-- =====================================================================
     PART 3: 20 Financial & Accounts Summary Cards
     ===================================================================== --}}
<div class="row g-2 mb-3">
    @php
        foreach ($part3Cards as $f) {
            echo '<div class="col-6 col-md-3">';
            echo '<a href="'.$f['url'].'" class="kpi-tile '.$f['bg'].'">';
            echo '<div class="kpi-tile-body">';
            echo '<div class="kpi-tile-icon"><i class="bi '.$f['icon'].'"></i></div>';
            echo '<div class="overflow-hidden">';
            echo '<div class="kpi-tile-title">'.e($f['title']).'</div>';
            echo '<div class="kpi-tile-value">'.e($f['val']).'</div>';
            echo '</div></div>';
            echo '<div class="kpi-tile-footer">'.e($f['sub']).'</div>';
            echo '</a></div>';
        }
    @endphp
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const zoneLabels = @json($zoneLabels);
    const zoneData = @json($zoneData);
    const subZoneLabels = @json($subZoneLabels);
    const subZoneData = @json($subZoneData);
    const problemLabels = @json($problemLabels);
    const problemData = @json($problemData);
    const months12 = @json($months12);
    const monthlyNew12 = @json($monthlyNewClients12);
    const companyPerf12 = @json($companyPerf12);
    const solverLabels = @json($solverLabels);
    const solverData = @json($solverData);

    const barColors12 = [
        '#0095ff', '#17c3b2', '#ffca3a', '#ff8c24',
        '#ff3b6b', '#a5a5af', '#7b2cbf', '#2ec46b',
        '#38b2ac', '#3dd5b0', '#9d65c9', '#c8550a'
    ];

    // 1. Zone Wise Donut
    new Chart(document.getElementById('zoneDonutChart'), {
        type: 'doughnut',
        data: {
            labels: zoneLabels,
            datasets: [{ data: zoneData, backgroundColor: ['#0095ff', '#26c6da', '#f59e0b', '#8b5cf6'] }]
        },
        options: { responsive: true, maintainAspectRatio: false, cutout: '55%', plugins: { legend: { position: 'right', labels: { boxWidth: 10, font: { size: 10 } } } } }
    });

    // 2. Sub-Zone Wise Donut
    new Chart(document.getElementById('subZoneDonutChart'), {
        type: 'doughnut',
        data: {
            labels: subZoneLabels,
            datasets: [{ data: subZoneData, backgroundColor: ['#0095ff', '#26c6da', '#ffca3a'] }]
        },
        options: { responsive: true, maintainAspectRatio: false, cutout: '55%', plugins: { legend: { position: 'right', labels: { boxWidth: 10, font: { size: 10 } } } } }
    });

    // 3. Monthly Problem Occurrence Donut
    new Chart(document.getElementById('monthlyProblemDonutChart'), {
        type: 'doughnut',
        data: {
            labels: problemLabels,
            datasets: [{ data: problemData, backgroundColor: ['#0095ff', '#26c6da', '#ef4444'] }]
        },
        options: { responsive: true, maintainAspectRatio: false, cutout: '55%', plugins: { legend: { position: 'right', labels: { boxWidth: 10, font: { size: 10 } } } } }
    });

    // 4. Most Problem Solver (Horizontal Bar)
    new Chart(document.getElementById('problemSolverChart'), {
        type: 'bar',
        data: {
            labels: solverLabels.length ? solverLabels : ['Support Team'],
            datasets: [{ label: 'Solved Tasks', data: solverData.length ? solverData : [0], backgroundColor: '#0095ff' }]
        },
        options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, scales: { x: { beginAtZero: true, max: 1 } } }
    });

    // 5. Monthly New Client (12-Month Colorful Bar)
    new Chart(document.getElementById('monthlyNewClientChart'), {
        type: 'bar',
        data: {
            labels: months12,
            datasets: [{ label: 'New Clients', data: monthlyNew12, backgroundColor: barColors12, borderRadius: 2 }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });

    // 6. Company Performance (Active Client 12-Month Bar)
    new Chart(document.getElementById('companyPerformanceChart'), {
        type: 'bar',
        data: {
            labels: months12,
            datasets: [{ label: 'Active Clients', data: companyPerf12, backgroundColor: ['#2ec46b', '#2ec46b', '#ffca3a', '#9d65c9', '#26c6da', '#9d65c9', '#26c6da', '#2ec46b', '#ff3b6b', '#7b2cbf', '#26c6da', '#2ec46b'], borderRadius: 2 }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
});
</script>
@endpush
