<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Employee;
use App\Models\EmployeeTask;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\SupportTicket;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $now = now();
        $monthStart =$now->copy()->startOfMonth();
        $monthEnd =$now->copy()->endOfMonth();
        $currentYm =$now->format('Y-m');

        // Part 1: Client & POP Summary Stats (20 Cards)
        $totalClients = Client::count();$runningClients = Client::where('status', '!=', 'left')->count();
        $inactiveClients = Client::where('status', 'inactive')->count();$waiverClients = Client::where('is_waiver', true)->orWhere('monthly_fee', '<=', 0)->count();

        $newClients = Client::whereBetween('created_at', [$monthStart, $monthEnd])->count();$renewedClients = Client::where('status', 'active')->whereBetween('updated_at', [$monthStart,$monthEnd])->count();
        $deactivatedClients = Client::whereIn('status', ['inactive', 'suspended'])->whereBetween('updated_at', [$monthStart, $monthEnd])->count();$leftClients = Client::where('status', 'left')->count();

        $billingClients = Invoice::where('billing_month', $currentYm)->distinct('client_id')->count('client_id');$paidClients = Invoice::where('billing_month', $currentYm)->where('status', 'paid')->distinct('client_id')->count('client_id');$partiallyPaid = Invoice::where('billing_month', $currentYm)->where('status', 'partial')->distinct('client_id')->count('client_id');$unpaidClients = Invoice::whereIn('status', ['unpaid', 'overdue'])->distinct('client_id')->count('client_id');

        $onlineClients = Client::where('status', 'active')->count();$blockedClients = Client::where('status', 'suspended')->count();
        $billDateExpire = Invoice::where('status', 'overdue')->count();$unpaidExtension = Invoice::where('status', 'partial')->count();

        $totalPops = Pop::count();$totalPopClients = Client::whereNotNull('pop_id')->count();
        $enabledPopClients = Client::whereNotNull('pop_id')->where('status', 'active')->count();$disabledPopClients = Client::whereNotNull('pop_id')->where('status', '!=', 'active')->count();

        // Ticket & Task Cards (4 Cards)
        $pendingTickets = SupportTicket::whereIn('status', ['open', 'pending'])->count();$processingTickets = SupportTicket::where('status', 'in_progress')->count();
        $pendingTasks = EmployeeTask::where('status', 'pending')->count();$processingTasks = EmployeeTask::where('status', 'in_progress')->count();

        // Part 3: Financial & Accounts Stats (20 Cards)
        $monthlyBill = (float) Invoice::where('billing_month',$currentYm)->sum('total_amount');
        if ($monthlyBill <= 0) {$monthlyBill = (float) Client::where('status', 'active')->sum('monthly_fee');
        }
        $collectedBill = (float) Payment::whereBetween('payment_date', [$monthStart, $monthEnd])->sum('amount');$discountAmount = (float) Invoice::where('billing_month', $currentYm)->sum('discount_amount');$totalDue = (float) Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('due_amount');
        $paidSalary = (float) Employee::where('status', 'active')->sum('salary');$cashOnHand = (float) Payment::sum('amount');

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

        // Donut Charts Data (Zone, Sub-Zone, Monthly Problem Occurrence)
        $popsList = Pop::withCount('clients')->take(4)->get();
        $zoneLabels =$popsList->pluck('name')->toArray();
        $zoneData =$popsList->pluck('clients_count')->map(fn ($v) => max(1, (int)$v))->toArray();
        if (empty($zoneLabels)) {
            $zoneLabels = ['MIRPUR-1', 'KALLYANPUR'];$zoneData = [75, 25];
        }

        $subZoneLabels = ['Uttar Bishil', 'Diyabari', 'Commissioner Road'];$subZoneData = [50, 25, 25];

        $problemLabels = ['NO INTERNET', 'SLOW SPEED', 'ONU LOS'];$problemData = [max(1, SupportTicket::count()), 0, 0];

        // Bar Charts Data (Jan - Dec)
        $months12 = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $monthlyNewClients12 = [];$companyPerf12 = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyNewClients12[] = Client::whereYear('created_at',$now->year)
                ->whereMonth('created_at', $m)
                ->count();

            $endOfM =$now->copy()->month($m)->endOfMonth();
            $companyPerf12[] = $endOfM->lte($now->copy()->endOfMonth())
                ? Client::where('status', '!=', 'left')->where('created_at', '<=', $endOfM)->count()
                : 0;
        }

        // Most Problem Solver (Horizontal Bar)
        $solvers = Employee::withCount('tasks')->orderByDesc('tasks_count')->take(5)->get();
        $solverLabels =$solvers->pluck('name')->toArray();
        $solverData =$solvers->pluck('tasks_count')->toArray();

        // Top 20 Unpaid Clients
        $topUnpaidClients = Client::with(['invoices' => fn ($q) =>$q->whereIn('status', ['unpaid', 'partial', 'overdue'])])
            ->whereHas('invoices', fn ($q) =>$q->whereIn('status', ['unpaid', 'partial', 'overdue']))
            ->get()
            ->map(function ($client) {
                $client->total_due_sum = (float)$client->invoices->sum('due_amount');

                return $client;
            })
            ->sortByDesc('total_due_sum')
            ->take(20)
            ->values();

        return view('dashboard.index', compact(
            'stats',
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
