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
        $rawMonth = $request->string('month')->toString();
        $month = preg_match('/^\d{4}-\d{2}$/', $rawMonth) ? $rawMonth : now()->format('Y-m');
        $periodStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();

        $financial = [
            'billed_month' => (float) Invoice::where('billing_month', $month)->sum('total_amount'),
            'collected_month' => (float) Payment::whereBetween('payment_date', [$periodStart, $periodEnd])->sum('amount'),
            'due_total' => (float) Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('due_amount'),
            'overdue_count' => Invoice::where('status', 'overdue')->count(),
        ];

        $paymentByMethod = Payment::selectRaw('payment_method, COUNT(*) as tx_count, SUM(amount) as total')
            ->groupBy('payment_method')
            ->get();

        $dueInvoices = Invoice::with(['client.package'])
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->orderByDesc('due_amount')
            ->take(20)
            ->get();

        $areaSummary = Pop::withCount([
            'clients as active_clients_count' => fn ($q) => $q->where('status', 'active'),
            'clients as total_clients_count',
        ])->get();

        $ticketSummary = SupportTicket::selectRaw('status, COUNT(*) as total')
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

    public function exportDueInvoices(): StreamedResponse
    {
        $invoices = Invoice::with('client')->whereIn('status', ['unpaid', 'partial', 'overdue'])->get();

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
