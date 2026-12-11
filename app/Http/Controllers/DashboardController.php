<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\CustomerRequest;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Server;
use App\Models\SupportTicket;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $now = now();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();

        $stats = [
            'total_clients' => Client::where('status', '!=', 'left')->count(),
            'running_clients' => Client::where('status', 'active')->count(),
            'inactive_clients' => Client::whereIn('status', ['inactive', 'suspended'])->count(),
            'new_clients' => Client::where('created_at', '>=', $monthStart)->count(),
            'left_clients' => Client::where('status', 'left')->count(),
            'waiver_clients' => Client::where('is_waiver', true)->where('status', 'active')->count(),
            'pending_requests' => CustomerRequest::where('status', 'pending')->count(),
            'total_employees' => Employee::where('status', 'active')->count(),
            'active_packages' => Package::where('status', 'active')->count(),
            'monthly_revenue' => (float) Payment::whereBetween('payment_date', [$monthStart, $monthEnd])->sum('amount'),
            'todays_collection' => (float) Payment::whereDate('payment_date', $now->toDateString())->sum('amount'),
            'pending_bills_amount' => (float) Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('due_amount'),
            'pending_bills_count' => Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])->count(),
            'open_tickets' => SupportTicket::whereIn('status', ['open', 'in_progress', 'pending'])->count(),
        ];

        // Last 6 months revenue & customer growth
        $monthLabels = [];
        $revenueSeries = [];
        $billedSeries = [];
        $clientGrowthSeries = [];

        for ($i = 5; $i >= 0; $i--) {
            $dt = $now->copy()->subMonths($i);
            $monthLabels[] = $dt->format('M Y');
            $start = $dt->copy()->startOfMonth();
            $end = $dt->copy()->endOfMonth();

            $revenueSeries[] = round((float) Payment::whereBetween('payment_date', [$start, $end])->sum('amount'), 2);
            $billedSeries[] = round((float) Invoice::where('billing_month', $dt->format('Y-m'))->sum('total_amount'), 2);
            $clientGrowthSeries[] = Client::whereDate('created_at', '<=', $end->toDateString())
                ->where('status', '!=', 'left')
                ->count();
        }

        // Payment collection breakdown by method (current month + all time fallback if 0)
        $paymentMethods = Payment::selectRaw('payment_method, SUM(amount) as total')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->toArray();

        $clientStatusBreakdown = [
            'Active' => Client::where('status', 'active')->count(),
            'Inactive' => Client::where('status', 'inactive')->count(),
            'Suspended' => Client::where('status', 'suspended')->count(),
            'Pending' => Client::where('status', 'pending')->count(),
            'Left' => Client::where('status', 'left')->count(),
        ];

        $recentPayments = Payment::with(['client', 'invoice', 'receiver'])
            ->latest('payment_date')
            ->take(6)
            ->get();

        $recentClients = Client::with(['package', 'pop'])
            ->latest()
            ->take(6)
            ->get();

        $recentTickets = SupportTicket::with(['client', 'category', 'assignedEmployee'])
            ->latest()
            ->take(6)
            ->get();

        $servers = Server::with('pop')->withCount('clients')->get();

        $recentActivities = ActivityLog::with('user')
            ->latest()
            ->take(8)
            ->get();

        return view('dashboard.index', compact(
            'stats',
            'monthLabels',
            'revenueSeries',
            'billedSeries',
            'clientGrowthSeries',
            'paymentMethods',
            'clientStatusBreakdown',
            'recentPayments',
            'recentClients',
            'recentTickets',
            'servers',
            'recentActivities'
        ));
    }
}
