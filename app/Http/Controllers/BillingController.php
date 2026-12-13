<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\BillingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BillingController extends Controller
{
    public function __construct(protected BillingService $billingService) {}

    public function index(Request $request): View|StreamedResponse
    {
        $query = Invoice::with([
            'client.user',
            'client.package',
            'client.pop',
            'client.mikrotikServer',
            'subscription.package',
            'payments' => fn ($q) => $q->latest('payment_date'),
        ]);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('customer_id', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('pppoe_username', 'like', "%{$search}%")
                            ->orWhere('ip_address', 'like', "%{$search}%");
                    });
            });
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($month = $request->string('billing_month')->toString()) {
            $query->where('billing_month', $month);
        }

        if ($popId = $request->string('pop_id')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('pop_id', $popId));
        }

        // Excel / CSV Export for Billing List
        if ($request->get('export') === 'excel') {
            $rows = (clone $query)->latest('invoice_date')->latest('id')->get();
            $filename = 'billing-list-'.now()->format('Y-m-d').'.csv';

            return response()->streamDownload(function () use ($rows) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, [
                    'C.Code', 'ID/IP', 'Cus. Name', 'MobileNumber', 'Zone', 'Cus. Type',
                    'Conn. Type', 'R.Address', 'Package', 'Speed', 'Ex.Date',
                    'M.Bill', 'Received', 'VAT', 'BalanceDue', 'PaymentDate', 'Server', 'M.Status', 'B.Status',
                ]);
                foreach ($rows as $inv) {
                    $c = $inv->client;
                    $pkg = $inv->subscription?->package ?? $c?->package;
                    $lastPay = $inv->payments->first();
                    fputcsv($handle, [
                        $c?->customer_id,
                        $c?->pppoe_username ?? $c?->user?->username ?? $c?->customer_id,
                        $c?->name,
                        $c?->phone,
                        $c?->pop?->name ?? 'Default Zone',
                        ucfirst($c?->connection_type ?? 'Home'),
                        'Optical Fiber',
                        $c?->ip_address ?? '-',
                        $pkg?->name ?? '-',
                        $pkg ? ($pkg->download_speed.'Mbps') : '-',
                        $inv->due_date?->format('d M Y') ?? '-',
                        $inv->total_amount,
                        $inv->paid_amount,
                        $inv->tax_amount ?? 0,
                        $inv->due_amount,
                        $lastPay?->payment_date?->format('d M Y') ?? '-',
                        $c?->mikrotikServer?->name ?? 'Main-Server',
                        ucfirst($c?->status ?? 'active'),
                        strtoupper($inv->status),
                    ]);
                }
                fclose($handle);
            }, $filename);
        }

        $perPage = in_array((int) $request->get('per_page'), [15, 25, 50, 100]) ? (int) $request->get('per_page') : 100;
        $invoices = $query->latest('invoice_date')->latest('id')->paginate($perPage)->withQueryString();

        $currentMonth = $request->string('billing_month')->toString() ?: now()->format('Y-m');

        $summary = [
            'paid_clients' => Invoice::where('billing_month', $currentMonth)->where('status', 'paid')->distinct('client_id')->count('client_id'),
            'unpaid_clients' => Invoice::where('billing_month', $currentMonth)->whereIn('status', ['unpaid', 'partial', 'overdue'])->distinct('client_id')->count('client_id'),
            'received_bill' => (float) Payment::whereBetween('payment_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
            'due_amount' => (float) Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('due_amount'),
            'generated_bill' => (float) Invoice::where('billing_month', $currentMonth)->sum('total_amount'),
            'advance_amount' => 0.00,
            'monthly_bill' => (float) Invoice::where('billing_month', $currentMonth)->sum('subtotal'),
        ];

        $clients = Client::where('status', '!=', 'left')->orderBy('name')->get();
        $pops = Pop::orderBy('name')->get();

        return view('billing.index', compact('invoices', 'summary', 'clients', 'pops'));
    }

    public function generateMonthly(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'billing_month' => ['required', 'date_format:Y-m'],
            'client_id' => ['nullable', 'exists:clients,id'],
        ]);

        $result = $this->billingService->generateMonthlyInvoices(
            $data['billing_month'],
            $data['client_id'] ?? null,
            $request->user()
        );

        return redirect()->route('billing.index', ['billing_month' => $data['billing_month']])
            ->with('success', "Generated {$result['created']} invoice(s) for {$data['billing_month']} ({$result['skipped']} already existed).");
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'billing_month' => ['required', 'date_format:Y-m'],
            'subtotal' => ['required', 'numeric', 'min:1'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $client = Client::findOrFail($data['client_id']);
            $invoice = $this->billingService->createSingleInvoice($client, $data, $request->user());

            return redirect()->route('billing.index')
                ->with('success', "Invoice {$invoice->invoice_number} created successfully.");
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['client.package', 'client.pop', 'items', 'payments.receiver', 'generator']);

        return view('billing.show', compact('invoice'));
    }

    public function print(Invoice $invoice): View
    {
        $invoice->load(['client.package', 'client.pop', 'items', 'payments.receiver']);
        $company = $this->companySettings();

        return view('billing.print', compact('invoice', 'company'));
    }

    public function downloadPdf(Invoice $invoice): Response
    {
        $invoice->load(['client.package', 'client.pop', 'items', 'payments.receiver']);
        $company = $this->companySettings();
        $pdf = Pdf::loadView('billing.pdf', compact('invoice', 'company'));

        return $pdf->download($invoice->invoice_number.'.pdf');
    }

    public function void(Invoice $invoice): RedirectResponse
    {
        if ((float) $invoice->paid_amount > 0) {
            return back()->with('error', 'Cannot void an invoice that already has recorded payments.');
        }
        $invoice->update(['status' => 'void', 'due_amount' => 0]);
        ActivityLogger::log('invoice.voided', "Voided invoice {$invoice->invoice_number}", $invoice);

        return back()->with('success', "Invoice {$invoice->invoice_number} marked as void.");
    }

    public function payments(Request $request): View|StreamedResponse
    {
        $query = Payment::with(['client.user', 'client.package', 'invoice', 'receiver']);

        if ($clientId = $request->string('client_id')->toString()) {
            $query->where('client_id', $clientId);
        }

        if ($fromDate = $request->string('from_date')->toString()) {
            $query->whereDate('payment_date', '>=', $fromDate);
        }

        if ($toDate = $request->string('to_date')->toString()) {
            $query->whereDate('payment_date', '<=', $toDate);
        }

        if ($receivedBy = $request->string('received_by')->toString()) {
            $query->where('received_by', $receivedBy);
        }

        if ($method = $request->string('payment_method')->toString()) {
            $query->where('payment_method', $method);
        }

        if ($transStatus = $request->string('trans_status')->toString()) {
            $query->whereHas('invoice', fn ($iq) => $iq->where('status', $transStatus));
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('receipt_number', 'like', "%{$search}%")
                    ->orWhere('transaction_id', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('customer_id', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->get('export') === 'csv') {
            $rows = (clone $query)->latest('payment_date')->get();
            $filename = 'daily-bill-collection-'.now()->format('Y-m-d').'.csv';

            return response()->streamDownload(function () use ($rows) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['Date', 'C.Code', 'UserName', 'Cus.Name', 'MobileNo', 'Note/Remarks', 'M.Bill', 'Received', 'VAT', 'Discount', 'BalanceDue', 'PaymentMethod', 'ReceivedBy']);
                foreach ($rows as $pay) {
                    $username = $pay->client?->user?->username ?? $pay->client?->customer_id ?? '-';
                    fputcsv($handle, [
                        $pay->payment_date?->format('d M Y h:i A'),
                        $pay->client?->customer_id,
                        $username,
                        $pay->client?->name,
                        $pay->client?->phone,
                        $pay->notes,
                        $pay->invoice?->total_amount ?? $pay->amount,
                        $pay->amount,
                        $pay->invoice?->tax_amount ?? 0,
                        $pay->invoice?->discount ?? 0,
                        $pay->invoice?->due_amount ?? 0,
                        strtoupper($pay->payment_method),
                        $pay->receiver?->name,
                    ]);
                }
                fclose($handle);
            }, $filename);
        }

        $filteredPayments = (clone $query)->get();
        $totalReceived = (float) $filteredPayments->sum('amount');
        $totalDiscount = (float) $filteredPayments->sum(fn ($p) => (float) ($p->invoice?->discount ?? 0));
        $totalDue = (float) Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('due_amount');

        $perPage = in_array((int) $request->get('per_page'), [10, 25, 50, 100]) ? (int) $request->get('per_page') : 25;
        $payments = $query->latest('payment_date')->paginate($perPage)->withQueryString();

        $allClients = Client::with(['user', 'package', 'invoices' => function ($q) {
            $q->whereIn('status', ['unpaid', 'partial', 'overdue'])->latest();
        }])->orderBy('name')->get();

        $staffUsers = User::whereHas('role', fn ($q) => $q->where('name', '!=', 'customer'))->orderBy('name')->get();
        $openInvoices = Invoice::with('client')->whereIn('status', ['unpaid', 'partial', 'overdue'])->latest()->get();

        return view('billing.payments', compact(
            'payments',
            'totalReceived',
            'totalDiscount',
            'totalDue',
            'allClients',
            'staffUsers',
            'openInvoices'
        ));
    }

    public function storePayment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'client_id' => ['nullable', 'exists:clients,id'],
            'invoice_id' => ['nullable', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string', 'max:50'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
            'payment_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $invoice = null;

            if (! empty($data['invoice_id'])) {
                $invoice = Invoice::findOrFail($data['invoice_id']);
            } elseif (! empty($data['client_id'])) {
                $client = Client::with('package')->findOrFail($data['client_id']);
                $invoice = Invoice::where('client_id', $client->id)
                    ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                    ->latest()
                    ->first();

                if (! $invoice) {
                    $billAmount = (float) $data['amount'] + (float) ($data['discount'] ?? 0);
                    $invoice = $this->billingService->createSingleInvoice($client, [
                        'billing_month' => now()->format('Y-m'),
                        'subtotal' => $billAmount,
                        'discount' => (float) ($data['discount'] ?? 0),
                        'due_date' => now()->toDateString(),
                        'description' => 'Monthly Internet Bill ('.now()->format('M Y').')',
                        'notes' => $data['notes'] ?? null,
                    ], $request->user());
                }
            } else {
                return back()->withInput()->with('error', 'Please select a client or invoice.');
            }

            if (! empty($data['discount']) && (float) $data['discount'] > 0 && (float) $invoice->discount == 0) {
                $discount = (float) $data['discount'];
                $invoice->update([
                    'discount' => $discount,
                    'total_amount' => max(0, (float) $invoice->total_amount - $discount),
                    'due_amount' => max(0, (float) $invoice->due_amount - $discount),
                ]);
            }

            $payment = $this->billingService->recordPayment($invoice, $data, $request->user());

            return back()
                ->with('success', "Bill Received! Receipt #{$payment->receipt_number} of ৳".number_format((float) $payment->amount, 2).' recorded successfully.');
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function receipt(Payment $payment): View
    {
        $payment->load(['client.package', 'invoice', 'receiver']);
        $company = $this->companySettings();

        return view('billing.receipt', compact('payment', 'company'));
    }

    protected function companySettings(): array
    {
        return [
            'name' => Setting::getValue('company_name', 'Smart ISP Bangladesh Ltd.'),
            'tagline' => Setting::getValue('company_tagline', 'Reliable Fiber Broadband'),
            'phone' => Setting::getValue('company_phone', '+880 1700-000100'),
            'email' => Setting::getValue('company_email', 'support@smartisp.local'),
            'address' => Setting::getValue('company_address', 'Dhaka, Bangladesh'),
        ];
    }
}
