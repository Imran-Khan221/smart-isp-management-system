<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\SupportTicket;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $popId = $isPopUser ? ($user->activePop()?->id ?? 0) : null;

        $rawMonth = $request->string('month')->toString();
        $month = preg_match('/^\d{4}-\d{2}$/', $rawMonth) ? $rawMonth : now()->format('Y-m');
        $periodStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();

        $invScope = fn ($q) => $q->when($isPopUser, fn ($iq) => $iq->whereHas('client', fn ($cq) => $user->scopeClientsForUser($cq)));
        $payScope = fn ($q) => $q->when($isPopUser, fn ($pq) => $pq->whereHas('client', fn ($cq) => $user->scopeClientsForUser($cq)));

        $financial = [
            'billed_month' => (float) $invScope(Invoice::query())->where('billing_month', $month)->sum('total_amount'),
            'collected_month' => (float) $payScope(Payment::query())->whereBetween('payment_date', [$periodStart, $periodEnd])->sum('amount'),
            'due_total' => (float) $invScope(Invoice::query())->whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('due_amount'),
            'overdue_count' => $invScope(Invoice::query())->where('status', 'overdue')->count(),
        ];

        $paymentByMethod = $payScope(Payment::query())
            ->selectRaw('payment_method, COUNT(*) as tx_count, SUM(amount) as total')
            ->groupBy('payment_method')
            ->get();

        $dueInvoices = $invScope(Invoice::with(['client.package']))
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->orderByDesc('due_amount')
            ->take(20)
            ->get();

        $areaSummary = Pop::when($isPopUser, fn ($q) => $q->where('id', $popId))
            ->withCount([
                'clients as active_clients_count' => fn ($q) => $q->where('status', 'active'),
                'clients as total_clients_count',
            ])->get();

        $ticketSummary = SupportTicket::when($isPopUser, fn ($q) => $q->whereHas('client', fn ($cq) => $user->scopeClientsForUser($cq)))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('reports.index', compact(
            'month',
            'financial',
            'paymentByMethod',
            'dueInvoices',
            'areaSummary',
            'ticketSummary'
        ));
    }

    public function exportDueInvoices(Request $request): StreamedResponse
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $popId = $isPopUser ? ($user->activePop()?->id ?? 0) : null;

        $invoices = Invoice::with('client')
            ->when($isPopUser, fn ($q) => $q->whereHas('client', fn ($cq) => $user->scopeClientsForUser($cq)))
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->get();

        return response()->streamDownload(function () use ($invoices) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Invoice Number', 'Customer ID', 'Client Name', 'Phone', 'Billing Month', 'Total (BDT)', 'Paid (BDT)', 'Due (BDT)', 'Status', 'Due Date']);
            foreach ($invoices as $inv) {
                fputcsv($handle, [
                    $inv->invoice_number,
                    $inv->client?->customer_id,
                    $inv->client?->name,
                    $inv->client?->phone,
                    $inv->billing_month,
                    $inv->total_amount,
                    $inv->paid_amount,
                    $inv->due_amount,
                    strtoupper($inv->status),
                    $inv->due_date->format('Y-m-d'),
                ]);
            }
            fclose($handle);
        }, 'due-invoices-'.now()->format('Ymd').'.csv');
    }
}
