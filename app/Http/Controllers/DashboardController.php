<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Employee;
use App\Models\EmployeeTask;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Setting;
use App\Models\SupportTicket;
use App\Services\TariffService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(protected TariffService $tariffService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;
        $popId = $activePop?->id;
        $empId = $isPopUser ? $user->assignedEmployeeId() : null;

        $now = now();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();
        $currentYm = $now->format('Y-m');

        $clientBase = fn () => Client::when($isPopUser, fn ($q) => $user->scopeClientsForUser($q));
        $invoiceBase = fn () => Invoice::when($isPopUser, fn ($q) => $q->whereHas('client', fn ($cq) => $user->scopeClientsForUser($cq)));
        $paymentBase = fn () => Payment::when($isPopUser, fn ($q) => $q->whereHas('client', fn ($cq) => $user->scopeClientsForUser($cq)));
        $ticketBase = fn () => SupportTicket::when($isPopUser, fn ($q) => $q->whereHas('client', fn ($cq) => $user->scopeClientsForUser($cq)));
        $employeeBase = fn () => Employee::when($isPopUser, fn ($q) => $popId
            ? $q->where('pop_id', $popId)
            : ($empId ? $q->whereKey($empId) : $q->whereRaw('1 = 0')));
        $taskBase = fn () => EmployeeTask::when($isPopUser, fn ($q) => $popId
            ? $q->whereHas('employee', fn ($eq) => $eq->where('pop_id', $popId))
            : ($empId ? $q->where('employee_id', $empId) : $q->whereRaw('1 = 0')));

        // Part 1: Client & POP Summary Stats
        $totalClients = $clientBase()->count();
        $runningClients = $clientBase()->where('status', '!=', 'left')->count();
        $inactiveClients = $clientBase()->where('status', 'inactive')->count();
        $waiverClients = $clientBase()->where(function ($q) {
            $q->where('is_waiver', true)->orWhere('monthly_fee', '<=', 0);
        })->count();

        $newClients = $clientBase()->whereBetween('created_at', [$monthStart, $monthEnd])->count();
        $renewedClients = $clientBase()->where('status', 'active')->whereBetween('updated_at', [$monthStart, $monthEnd])->count();
        $deactivatedClients = $clientBase()->whereIn('status', ['inactive', 'suspended'])->whereBetween('updated_at', [$monthStart, $monthEnd])->count();
        $leftClients = $clientBase()->where('status', 'left')->count();

        $billingClients = $invoiceBase()->where('billing_month', $currentYm)->distinct('client_id')->count('client_id');
        $paidClients = $invoiceBase()->where('billing_month', $currentYm)->where('status', 'paid')->distinct('client_id')->count('client_id');
        $partiallyPaid = $invoiceBase()->where('billing_month', $currentYm)->where('status', 'partial')->distinct('client_id')->count('client_id');
        $unpaidClients = $invoiceBase()->whereIn('status', ['unpaid', 'overdue'])->distinct('client_id')->count('client_id');

        $onlineClients = $clientBase()->where('is_online', true)->count();
        $blockedClients = $clientBase()->where('status', 'suspended')->count();
        $billDateExpire = $invoiceBase()->where('status', 'overdue')->count();
        $unpaidExtension = $invoiceBase()->where('status', 'partial')->count();

        $totalPops = $isPopUser ? ($activePop ? 1 : 0) : Pop::count();
        $totalPopClients = $isPopUser ? $totalClients : Client::whereNotNull('pop_id')->count();
        $enabledPopClients = $isPopUser
            ? $clientBase()->where('status', 'active')->count()
            : Client::whereNotNull('pop_id')->where('status', 'active')->count();
        $disabledPopClients = $isPopUser
            ? $clientBase()->where('status', '!=', 'active')->count()
            : Client::whereNotNull('pop_id')->where('status', '!=', 'active')->count();

        // Ticket & Task Cards
        $pendingTickets = $ticketBase()->whereIn('status', ['open', 'pending'])->count();
        $processingTickets = $ticketBase()->where('status', 'in_progress')->count();
        $pendingTasks = $taskBase()->where('status', 'pending')->count();
        $processingTasks = $taskBase()->where('status', 'in_progress')->count();

        // Part 3: Financial & Accounts Stats
        $monthlyBill = (float) $invoiceBase()->where('billing_month', $currentYm)->sum('total_amount');
        if ($monthlyBill <= 0) {
            $monthlyBill = (float) $clientBase()->where('status', 'active')->sum('monthly_fee');
        }
        $collectedBill = (float) $paymentBase()->whereBetween('payment_date', [$monthStart, $monthEnd])->sum('amount');
        $discountAmount = (float) $invoiceBase()->where('billing_month', $currentYm)->sum('discount');
        $totalDue = (float) $invoiceBase()->whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('due_amount');
        $paidSalary = (float) $employeeBase()->where('status', 'active')->sum('salary');
        $cashOnHand = (float) $paymentBase()->sum('amount');

        $popSummary = null;
        if ($isPopUser && $activePop) {
            $fundRow = Setting::where('key', 'pop_funding_history')->first();
            $fundHistory = $fundRow && $fundRow->value ? (json_decode($fundRow->value, true) ?: []) : [];
            $tariffBilled = collect($fundHistory)
                ->filter(fn ($fh) => ((int) ($fh['pop_id'] ?? 0) === $activePop->id || ($fh['reseller_name'] ?? '') === $activePop->name) && (float) ($fh['fund_amount'] ?? 0) < 0)
                ->sum(fn ($fh) => abs((float) ($fh['fund_amount'] ?? 0)));

            $popSummary = [
                'pop' => $activePop,
                'tariff' => $this->tariffService->findTariff($activePop->tariff_name),
                'commission_percent' => 0,
                'monthly_collected' => $collectedBill,
                'monthly_pop_share' => max(0, $collectedBill - $tariffBilled),
                'monthly_admin_share' => $tariffBilled,
                'total_collected' => $cashOnHand,
                'total_pop_share' => max(0, $cashOnHand - $tariffBilled),
                'total_admin_share' => $tariffBilled,
                'wallet_balance' => (float) $activePop->wallet_balance,
            ];
        }

        $stats = [
            'total_clients' => $totalClients,
            'running_clients' => $runningClients,
            'inactive_clients' => $inactiveClients,
            'waiver_clients' => $waiverClients,
            'new_clients' => $newClients,
            'renewed_clients' => $renewedClients,
            'deactivated_clients' => $deactivatedClients,
            'left_clients' => $leftClients,
            'billing_clients' => $billingClients,
            'paid_clients' => $paidClients,
            'partially_paid' => $partiallyPaid,
            'unpaid_clients' => $unpaidClients,
            'online_clients' => $onlineClients,
            'blocked_clients' => $blockedClients,
            'bill_date_expire' => $billDateExpire,
            'unpaid_extension' => $unpaidExtension,
            'total_pops' => $totalPops,
            'total_pop_clients' => $totalPopClients,
            'enabled_pop_clients' => $enabledPopClients,
            'disabled_pop_clients' => $disabledPopClients,
            'pending_tickets' => $pendingTickets,
            'processing_tickets' => $processingTickets,
            'pending_tasks' => $pendingTasks,
            'processing_tasks' => $processingTasks,
            'monthly_bill' => $monthlyBill,
            'collected_bill' => $collectedBill,
            'discount' => $discountAmount,
            'total_due' => $totalDue,
            'paid_salary' => $paidSalary,
            'cash_on_hand' => $cashOnHand,
        ];

        // Donut Charts Data
        $popsList = Pop::when($isPopUser, fn ($q) => $q->where('id', $popId ?? 0))
            ->withCount('clients')
            ->take(4)
            ->get();
        $zoneLabels = $popsList->pluck('name')->toArray();
        $zoneData = $popsList->pluck('clients_count')->map(fn ($v) => max(1, (int) $v))->toArray();
        if (empty($zoneLabels)) {
            $zoneLabels = ['MIRPUR-1', 'KALLYANPUR'];
            $zoneData = [75, 25];
        }

        $subZoneLabels = ['Uttar Bishil', 'Diyabari', 'Commissioner Road'];
        $subZoneData = [50, 25, 25];

        $problemLabels = ['NO INTERNET', 'SLOW SPEED', 'ONU LOS'];
        $problemData = [max(1, $ticketBase()->count()), 0, 0];

        // Bar Charts Data (Jan - Dec)
        $months12 = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $monthlyNewClients12 = [];
        $companyPerf12 = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyNewClients12[] = $clientBase()
                ->whereYear('created_at', $now->year)
                ->whereMonth('created_at', $m)
                ->count();

            $endOfM = $now->copy()->month($m)->endOfMonth();
            $companyPerf12[] = $endOfM->lte($now->copy()->endOfMonth())
                ? $clientBase()->where('status', '!=', 'left')->where('created_at', '<=', $endOfM)->count()
                : 0;
        }

        // Most Problem Solver (Horizontal Bar)
        $solvers = $employeeBase()->withCount('tasks')->orderByDesc('tasks_count')->take(5)->get();
        $solverLabels = $solvers->pluck('name')->toArray();
        $solverData = $solvers->pluck('tasks_count')->toArray();

        // Top 20 Unpaid Clients
        $topUnpaidClients = $clientBase()
            ->with(['invoices' => fn ($q) => $q->whereIn('status', ['unpaid', 'partial', 'overdue'])])
            ->whereHas('invoices', fn ($q) => $q->whereIn('status', ['unpaid', 'partial', 'overdue']))
            ->get()
            ->map(function ($client) {
                $client->total_due_sum = (float) $client->invoices->sum('due_amount');

                return $client;
            })
            ->sortByDesc('total_due_sum')
            ->take(20)
            ->values();

        return view('dashboard.index', compact(
            'stats',
            'popSummary',
            'isPopUser',
            'zoneLabels',
            'zoneData',
            'subZoneLabels',
            'subZoneData',
            'problemLabels',
            'problemData',
            'months12',
            'monthlyNewClients12',
            'companyPerf12',
            'solverLabels',
            'solverData',
            'topUnpaidClients'
        ));
    }
}
