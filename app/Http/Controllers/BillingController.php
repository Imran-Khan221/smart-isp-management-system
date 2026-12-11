<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\BillingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Throwable;

class BillingController extends Controller
{
    public function __construct(protected BillingService $billingService) {}

    public function index(Request $request): View
    {
        $query = Invoice::with(['client', 'subscription.package']);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('customer_id', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }
        if ($month = $request->string('billing_month')->toString()) {
            $query->where('billing_month', $month);
        }

        $invoices = $query->latest('invoice_date')->latest('id')->paginate(15)->withQueryString();

        $summary = [
            'total_invoices' => Invoice::count(),
            'paid_invoices' => Invoice::where('status', 'paid')->count(),
            'unpaid_invoices' => Invoice::where('status', 'unpaid')->count(),
            'partial_invoices' => Invoice::where('status', 'partial')->count(),
            'overdue_invoices' => Invoice::where('status', 'overdue')->count(),
            'monthly_revenue' => (float) Payment::whereBetween('payment_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
            'daily_collection' => (float) Payment::whereDate('payment_date', now()->toDateString())->sum('amount'),
            'total_due' => (float) Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('due_amount'),
        ];

        $clients = Client::where('status', '!=', 'left')->orderBy('name')->get();

        return view('billing.index', compact('invoices', 'summary', 'clients'));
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

            return redirect()->route('billing.show', $invoice)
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

    public function payments(Request $request): View
    {
        $query = Payment::with(['client', 'invoice', 'receiver']);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('receipt_number', 'like', "%{$search}%")
                    ->orWhere('transaction_id', 'like', "%{$search}%")
                    ->orWhereHas('client', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('customer_id', 'like', "%{$search}%"));
            });
        }
        if ($method = $request->string('payment_method')->toString()) {
            $query->where('payment_method', $method);
        }
        if ($date = $request->string('date')->toString()) {
            $query->whereDate('payment_date', $date);
        }

        $payments = $query->latest('payment_date')->paginate(15)->withQueryString();
        $dailyTotal = (float) Payment::whereDate('payment_date', $request->string('date')->toString() ?: now()->toDateString())->sum('amount');
        $monthlyTotal = (float) Payment::whereBetween('payment_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount');
        $openInvoices = Invoice::with('client')->whereIn('status', ['unpaid', 'partial', 'overdue'])->latest()->get();

        return view('billing.payments', compact('payments', 'dailyTotal', 'monthlyTotal', 'openInvoices'));
    }

    public function storePayment(StorePaymentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $invoice = Invoice::findOrFail($data['invoice_id']);

        try {
            $payment = $this->billingService->recordPayment($invoice, $data, $request->user());

            return redirect()->route('billing.receipt', $payment)
                ->with('success', "Payment {$payment->receipt_number} of ৳".number_format((float) $payment->amount, 2).' recorded successfully.');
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
