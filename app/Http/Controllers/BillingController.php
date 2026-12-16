<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Server;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\BillingService;
use App\Services\MikroTikService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BillingController extends Controller
{
    public function __construct(
        protected BillingService $billingService,
        protected MikroTikService $mikroTikService
    ) {}

    public function index(Request $request): View|StreamedResponse
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;
        $popScopeId = $isPopUser ? ($activePop?->id ?? 0) : null;

        $rawMonth = $request->string('billing_month')->toString();
        $currentMonth = preg_match('/^\d{4}-\d{2}$/', $rawMonth) ? $rawMonth : now()->format('Y-m');
        $monthStart = Carbon::createFromFormat('Y-m', $currentMonth)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        if (! $isPopUser && Client::where('status', 'active')->where('is_waiver', false)->exists()) {
            try {
                $this->billingService->generateMonthlyInvoices($currentMonth, null, $request->user());
            } catch (Throwable) {
                // Ignore if already generated
            }
        }

        $query = Invoice::with([
            'client.user',
            'client.package',
            'client.pop',
            'client.server',
            'subscription.package',
            'payments' => fn ($q) => $q->latest('payment_date'),
        ]);

        if ($isPopUser) {
            $query->whereHas('client', fn ($cq) => $cq->where('pop_id', $popScopeId));
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $like = '%'.mb_strtolower($search).'%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(invoice_number) LIKE ?', [$like])
                    ->orWhereHas('client', function ($cq) use ($like) {
                        $cq->whereRaw('LOWER(name) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(customer_id) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(phone) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(COALESCE(pppoe_username, \'\')) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(COALESCE(ip_address, \'\')) LIKE ?', [$like])
                            ->orWhereHas('user', fn ($uq) => $uq->whereRaw('LOWER(username) LIKE ?', [$like]));
                    });
            });
        }

        if ($status = $request->string('status')->toString()) {
            if ($status === 'due') {
                $query->whereIn('status', ['unpaid', 'partial', 'overdue']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($month = $request->string('billing_month')->toString()) {
            $query->where('billing_month', $month);
        }

        if ($popId = $request->string('pop_id')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('pop_id', $popId));
        }

        if ($subZone = $request->string('sub_zone')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('area', 'like', "%{$subZone}%"));
        }

        if ($serverId = $request->string('server_id')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('server_id', $serverId));
        }

        if ($packageId = $request->string('package_id')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('package_id', $packageId));
        }

        if ($profileFilter = $request->string('profile_filter')->toString()) {
            $query->whereHas('client.package', fn ($pq) => $pq->where('mikrotik_profile', $profileFilter)->orWhere('name', $profileFilter));
        }

        if ($mikrotikStatus = $request->string('mikrotik_status')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('status', $mikrotikStatus));
        }

        if ($connType = $request->string('connection_type')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('protocol', $connType)->orWhere('connection_type', $connType));
        }

        if ($connMedia = $request->string('conn_media')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('connection_type', $connMedia));
        }

        if ($box = $request->string('box')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('box', $box));
        }

        if ($clientType = $request->string('client_type')->toString()) {
            if ($clientType === 'VIP') {
                $query->whereHas('client', fn ($cq) => $cq->where('is_waiver', true));
            } else {
                $query->whereHas('client', fn ($cq) => $cq->where('notes', 'like', "%{$clientType}%"));
            }
        }

        if ($customStatus = $request->string('custom_status')->toString()) {
            if ($customStatus === 'vip') {
                $query->whereHas('client', fn ($cq) => $cq->where('is_waiver', true));
            }
        }

        if ($empId = $request->string('employee_id')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('assigned_technician_id', $empId));
        }

        if ($fromEx = $request->string('from_ex_date')->toString()) {
            $query->whereDay('due_date', '>=', (int) $fromEx);
        }

        if ($toEx = $request->string('to_ex_date')->toString()) {
            $query->whereDay('due_date', '<=', (int) $toEx);
        }

        if ($fromDate = $request->string('from_date')->toString()) {
            $query->whereDate('due_date', '>=', $fromDate);
        }

        if ($toDate = $request->string('to_date')->toString()) {
            $query->whereDate('due_date', '<=', $toDate);
        }

        if ($request->get('export') === 'excel') {
            $rows = (clone $query)->latest('invoice_date')->latest('id')->get();
            $filename = 'billing-list-'.now()->format('Y-m-d').'.csv';

            return response()->streamDownload(function () use ($rows) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, [
                    'C.Code', 'ID/IP', 'Cus. Name', 'MobileNumber', 'Zone', 'Cus. Type',
                    'Conn. Type', 'R.Address', 'Package', 'Speed', 'Ex.Date',
                    'M.Bill', 'Received', 'VAT', 'BalanceDue', 'Advance', 'PaymentDate', 'Server', 'M.Status', 'B.Status',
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
                        $c?->zone ?: ($c?->pop?->name ?? 'MIRPUR-1'),
                        'Home',
                        $c?->connection_type ?? 'Optical Fiber',
                        $c?->ip_address ?? '-',
                        $pkg ? "{$pkg->name} (".number_format((float) $pkg->monthly_price, 0).')' : '-',
                        $pkg?->mikrotik_profile ?: ($pkg ? $pkg->download_speed_mbps.'Mbps' : '-'),
                        $inv->due_date?->format('d') ?? '10',
                        $inv->total_amount,
                        $inv->paid_amount,
                        $inv->tax_amount ?? 0,
                        $inv->due_amount,
                        0,
                        $lastPay?->payment_date?->format('M-d-Y') ?? '-',
                        $c?->server?->name ?? 'Main',
                        ucfirst($c?->status ?? 'active'),
                        strtoupper($inv->status),
                    ]);
                }
                fclose($handle);
            }, $filename);
        }

        $sort = $request->string('sort')->toString();
        $dir = strtolower($request->string('dir')->toString()) === 'desc' ? 'desc' : 'asc';
        if ($sort === 'pppoe_username') {
            $query->orderByRaw("(SELECT LOWER(COALESCE(pppoe_username, customer_id, '')) FROM clients WHERE clients.id = invoices.client_id) {$dir}");
        } elseif ($sort === 'zone') {
            $query->orderByRaw("(SELECT LOWER(COALESCE(zone, area, '')) FROM clients WHERE clients.id = invoices.client_id) {$dir}");
        } elseif ($sort === 'due_date') {
            $query->orderBy('due_date', $dir)->orderBy('id', $dir);
        } else {
            $query->latest('invoice_date')->latest('id');
        }

        $perPage = in_array((int) $request->get('per_page'), [15, 25, 50, 100, 500, 1000], true) ? (int) $request->get('per_page') : 100;
        $invoices = $query->paginate($perPage)->withQueryString();

        $clientIds = $invoices->pluck('client_id')->filter()->unique()->all();
        $clientTotalDues = Invoice::whereIn('client_id', $clientIds)
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->selectRaw('client_id, SUM(due_amount) as total_due')
            ->groupBy('client_id')
            ->pluck('total_due', 'client_id');

        $invScope = fn () => Invoice::when($isPopUser, fn ($q) => $q->whereHas('client', fn ($cq) => $cq->where('pop_id', $popScopeId)));
        $payScope = fn () => Payment::when($isPopUser, fn ($q) => $q->whereHas('client', fn ($cq) => $cq->where('pop_id', $popScopeId)));

        $summary = [
            'paid_clients' => $invScope()->where('billing_month', $currentMonth)->where('status', 'paid')->distinct('client_id')->count('client_id'),
            'unpaid_clients' => $invScope()->where('billing_month', $currentMonth)->whereIn('status', ['unpaid', 'partial', 'overdue'])->distinct('client_id')->count('client_id'),
            'received_bill' => (float) $payScope()->whereBetween('payment_date', [$monthStart, $monthEnd])->sum('amount'),
            'due_amount' => (float) $invScope()->whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('due_amount'),
            'generated_bill' => (float) $invScope()->where('billing_month', $currentMonth)->sum('total_amount'),
            'advance_amount' => 0.00,
            'monthly_bill' => (float) $invScope()->where('billing_month', $currentMonth)->sum('subtotal'),
        ];

        $clients = Client::with('package')
            ->where('status', '!=', 'left')
            ->when($isPopUser, fn ($q) => $q->where('pop_id', $popScopeId))
            ->orderBy('name')->get();
        $pops = $isPopUser && $activePop ? collect([$activePop]) : Pop::orderBy('name')->get();
        $servers = Server::orderBy('name')->get();
        $packages = Package::where('status', 'active')->orderBy('monthly_price')->get();
        $employees = Employee::where('status', 'active')->orderBy('name')->get();
        $areas = Client::when($isPopUser, fn ($q) => $q->where('pop_id', $popScopeId))
            ->whereNotNull('area')->where('area', '!=', '')->distinct()->pluck('area');

        return view('billing.index', compact(
            'invoices',
            'summary',
            'clients',
            'pops',
            'servers',
            'packages',
            'employees',
            'areas',
            'clientTotalDues'
        ));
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
            ->with('success', "Generated {$result['created']} package-based invoice(s) for {$data['billing_month']} ({$result['skipped']} already existed).");
    }

    public function toggleMikrotikStatus(Request $request, Client $client): JsonResponse|RedirectResponse
    {
        if ($request->user()?->isPopUser() && (int) $client->pop_id !== (int) ($request->user()->activePop()?->id ?? 0)) {
            abort(403, 'Unauthorized client access.');
        }
        $enable = $request->boolean('enable', $client->status !== 'active');
        $client->update(['status' => $enable ? 'active' : 'suspended']);

        $mkResult = $this->mikroTikService->toggleClientSecret($client, $enable, $request->user());
        $msg = $mkResult['success']
            ? $mkResult['message']
            : 'Client status updated to '.($enable ? 'Active' : 'Disabled')." in software. ({$mkResult['message']})";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'enabled' => $enable,
                'mikrotik_synced' => $mkResult['success'],
                'message' => $msg,
            ]);
        }

        return back()->with('success', $msg);
    }

    public function extendDueDate(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'due_date' => ['required', 'date'],
        ]);

        $invoice->update([
            'due_date' => $data['due_date'],
            'status' => ((float) $invoice->due_amount > 0 && $invoice->status === 'overdue') ? 'unpaid' : $invoice->status,
        ]);

        ActivityLogger::log('invoice.date_extended', "Extended billing due date for {$invoice->invoice_number} to {$data['due_date']}", $invoice);

        return back()->with('success', 'Billing expiry date updated to '.Carbon::parse($data['due_date'])->format('d M Y').'.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'string'],
            'invoice_ids' => ['required', 'array', 'min:1'],
            'invoice_ids.*' => ['integer', 'exists:invoices,id'],
            'pop_id' => ['nullable', 'exists:pops,id'],
            'server_id' => ['nullable', 'exists:servers,id'],
            'package_id' => ['nullable', 'exists:packages,id'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'extend_days' => ['nullable', 'integer', 'min:1', 'max:60'],
            'status_value' => ['nullable', 'string'],
            'area_value' => ['nullable', 'string', 'max:120'],
        ]);

        $invoices = Invoice::with('client.server')->whereIn('id', $data['invoice_ids'])->get();
        $count = 0;

        foreach ($invoices as $inv) {
            $client = $inv->client;
            if (! $client) {
                continue;
            }

            switch ($data['action']) {
                case 'disable_clients':
                    $client->update(['status' => 'suspended']);
                    $this->mikroTikService->toggleClientSecret($client, false, $request->user());
                    $count++;
                    break;

                case 'enable_clients':
                    $client->update(['status' => 'active']);
                    $this->mikroTikService->toggleClientSecret($client, true, $request->user());
                    $count++;
                    break;

                case 'status_change':
                    if (! empty($data['status_value'])) {
                        $enable = $data['status_value'] === 'active';
                        $client->update(['status' => $data['status_value']]);
                        $this->mikroTikService->toggleClientSecret($client, $enable, $request->user());
                        $count++;
                    }
                    break;

                case 'zone_change':
                    if (! empty($data['pop_id'])) {
                        $pop = Pop::find($data['pop_id']);
                        if ($pop) {
                            $client->update(['pop_id' => $pop->id, 'zone' => $pop->name]);
                            $count++;
                        }
                    }
                    break;

                case 'district_change':
                case 'thana_change':
                    if (! empty($data['area_value'])) {
                        $client->update(['area' => $data['area_value']]);
                        $count++;
                    }
                    break;

                case 'migrate_server':
                    if (! empty($data['server_id'])) {
                        $client->update(['server_id' => $data['server_id']]);
                        $count++;
                    }
                    break;

                case 'vip_add':
                    $notes = trim(($client->notes ?? '').' [VIP]');
                    $client->update(['notes' => $notes]);
                    $count++;
                    break;

                case 'vip_remove':
                    $notes = trim(str_replace('[VIP]', '', (string) $client->notes));
                    $client->update(['notes' => $notes]);
                    $count++;
                    break;

                case 'profile_change':
                    if (! empty($data['package_id'])) {
                        $pkg = Package::find($data['package_id']);
                        if ($pkg) {
                            $client->update(['package_id' => $pkg->id, 'monthly_fee' => $pkg->monthly_price]);
                            $count++;
                        }
                    }
                    break;

                case 'assign_employee':
                    if (! empty($data['employee_id'])) {
                        $client->update(['assigned_technician_id' => $data['employee_id']]);
                        $count++;
                    }
                    break;

                case 'extend_date':
                    $days = (int) ($data['extend_days'] ?? 5);
                    $baseDate = $inv->due_date ? Carbon::parse($inv->due_date) : now();
                    $inv->update(['due_date' => $baseDate->addDays($days)->toDateString()]);
                    $count++;
                    break;

                case 'sync_mikrotik':
                    if ($client->server) {
                        $this->mikroTikService->syncServer($client->server, $request->user());
                        $count++;
                    }
                    break;

                case 'sms_clients':
                case 'email_clients':
                    ActivityLogger::log('billing.'.$data['action'], "Queued notification for {$client->name} ({$client->phone})", $inv);
                    $count++;
                    break;
            }
        }

        return back()->with('success', "Bulk action completed successfully for {$count} client(s).");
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

    public function show(Request $request, Invoice $invoice): View
    {
        if ($request->user()?->isPopUser() && (int) $invoice->client?->pop_id !== (int) ($request->user()->activePop()?->id ?? 0)) {
            abort(403, 'Unauthorized invoice access.');
        }
        $invoice->load(['client.package', 'client.pop', 'items', 'payments.receiver', 'generator']);

        return view('billing.show', compact('invoice'));
    }

    public function print(Request $request, Invoice $invoice): View
    {
        if ($request->user()?->isPopUser() && (int) $invoice->client?->pop_id !== (int) ($request->user()->activePop()?->id ?? 0)) {
            abort(403, 'Unauthorized invoice access.');
        }
        $invoice->load(['client.package', 'client.pop', 'items', 'payments.receiver']);
        $company = $this->companySettings();

        return view('billing.print', compact('invoice', 'company'));
    }

    public function downloadPdf(Request $request, Invoice $invoice): Response
    {
        if ($request->user()?->isPopUser() && (int) $invoice->client?->pop_id !== (int) ($request->user()->activePop()?->id ?? 0)) {
            abort(403, 'Unauthorized invoice access.');
        }
        $invoice->load(['client.package', 'client.pop', 'items', 'payments.receiver']);
        $company = $this->companySettings();
        $pdf = Pdf::loadView('billing.pdf', compact('invoice', 'company'));

        return $pdf->download($invoice->invoice_number.'.pdf');
    }

    public function void(Request $request, Invoice $invoice): RedirectResponse
    {
        if ($request->user()?->isPopUser() && (int) $invoice->client?->pop_id !== (int) ($request->user()->activePop()?->id ?? 0)) {
            abort(403, 'Unauthorized invoice access.');
        }
        if ((float) $invoice->paid_amount > 0) {
            return back()->with('error', 'Cannot void an invoice that already has recorded payments.');
        }
        $invoice->update(['status' => 'void', 'due_amount' => 0]);
        ActivityLogger::log('invoice.voided', "Voided invoice {$invoice->invoice_number}", $invoice);

        return back()->with('success', "Invoice {$invoice->invoice_number} marked as void.");
    }

    public function payments(Request $request): View|StreamedResponse
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $popScopeId = $isPopUser ? ($user->activePop()?->id ?? 0) : null;

        if (! $isPopUser && Client::where('status', 'active')->where('is_waiver', false)->exists()) {
            try {
                $this->billingService->generateMonthlyInvoices(now()->format('Y-m'), null, $request->user());
            } catch (Throwable) {
                // Ignore if already generated
            }
        }

        $query = Payment::with(['client.user', 'client.package', 'invoice', 'receiver', 'approver']);
        if ($isPopUser) {
            $query->whereHas('client', fn ($cq) => $cq->where('pop_id', $popScopeId));
        }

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

        if ($approvedBy = $request->string('approved_by')->toString()) {
            $query->where('approved_by', $approvedBy);
        }

        if ($createdBy = $request->string('created_by')->toString()) {
            $query->where('received_by', $createdBy);
        }

        if ($method = $request->string('payment_method')->toString()) {
            $query->where('payment_method', $method);
        }

        if ($transStatus = $request->string('trans_status')->toString()) {
            if ($transStatus === 'approved') {
                $query->whereNotNull('approved_by');
            } elseif ($transStatus === 'pending') {
                $query->whereNull('approved_by');
            } else {
                $query->whereHas('invoice', fn ($iq) => $iq->where('status', $transStatus));
            }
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
                fputcsv($handle, ['Date', 'C.Code', 'UserName', 'Cus.Name', 'MobileNo', 'Note/Remarks', 'M.Bill', 'Received', 'VAT', 'Discount', 'BalanceDue', 'PaymentMethod', 'ReceivedBy', 'ApprovedBy', 'CreatedBy']);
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
                        $pay->receiver?->name ?? '-',
                        $pay->approver?->name ?? '',
                        $pay->receiver?->username ?? $pay->receiver?->name ?? '-',
                    ]);
                }
                fclose($handle);
            }, $filename);
        }

        $filteredPayments = (clone $query)->get();
        $totalReceived = (float) $filteredPayments->sum('amount');
        $totalDiscount = (float) $filteredPayments->sum(fn ($p) => (float) ($p->invoice?->discount ?? 0));
        $totalDue = (float) Invoice::when($isPopUser, fn ($q) => $q->whereHas('client', fn ($cq) => $cq->where('pop_id', $popScopeId)))
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->sum('due_amount');

        $perPage = in_array((int) $request->get('per_page'), [10, 25, 50, 100]) ? (int) $request->get('per_page') : 25;
        $payments = $query->latest('payment_date')->paginate($perPage)->withQueryString();

        $allClients = Client::with(['user', 'package', 'invoices' => function ($q) {
            $q->whereIn('status', ['unpaid', 'partial', 'overdue'])->latest();
        }])->when($isPopUser, fn ($q) => $q->where('pop_id', $popScopeId))
            ->orderBy('name')->get();

        $staffUsers = User::whereHas('role', fn ($q) => $q->where('name', '!=', 'customer'))->orderBy('name')->get();
        $openInvoices = Invoice::with('client')
            ->when($isPopUser, fn ($q) => $q->whereHas('client', fn ($cq) => $cq->where('pop_id', $popScopeId)))
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])->latest()->get();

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

    public function bulkPaymentAction(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,delete'],
            'payment_ids' => ['required', 'array', 'min:1'],
            'payment_ids.*' => ['integer', 'exists:payments,id'],
        ]);

        $payments = Payment::with('invoice')->whereIn('id', $data['payment_ids'])->get();
        $count = 0;

        if ($data['action'] === 'approve') {
            foreach ($payments as $pay) {
                $pay->update([
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                ]);
                ActivityLogger::log('payment.approved', "Approved receipt #{$pay->receipt_number}", $pay);
                $count++;
            }

            return back()->with('success', "{$count} transaction(s) approved by {$request->user()->name}.");
        }

        foreach ($payments as $pay) {
            if ($pay->invoice) {
                $newPaid = max(0, (float) $pay->invoice->paid_amount - (float) $pay->amount);
                $newDue = max(0, (float) $pay->invoice->total_amount - $newPaid);
                $pay->invoice->update([
                    'paid_amount' => $newPaid,
                    'due_amount' => $newDue,
                    'status' => $newPaid > 0 ? 'partial' : ($pay->invoice->due_date?->isPast() ? 'overdue' : 'unpaid'),
                ]);
            }
            ActivityLogger::log('payment.deleted', "Deleted receipt #{$pay->receipt_number}", $pay);
            $pay->delete();
            $count++;
        }

        return back()->with('success', "{$count} transaction(s) deleted and invoice balance restored.");
    }

    public function storePayment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'client_id' => ['nullable', 'exists:clients,id'],
            'invoice_id' => ['nullable', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string', 'max:50'],
            'transaction_id' => ['nullable', 'string', 'max:100', 'unique:payments,transaction_id'],
            'payment_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $invoice = null;

            if (! empty($data['invoice_id'])) {
                $invoice = Invoice::with('client')->findOrFail($data['invoice_id']);
                if ($request->user()?->isPopUser() && (int) $invoice->client?->pop_id !== (int) ($request->user()->activePop()?->id ?? 0)) {
                    abort(403, 'Unauthorized invoice payment.');
                }
            } elseif (! empty($data['client_id'])) {
                $client = Client::with('package')->findOrFail($data['client_id']);
                if ($request->user()?->isPopUser() && (int) $client->pop_id !== (int) ($request->user()->activePop()?->id ?? 0)) {
                    abort(403, 'Unauthorized client payment.');
                }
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

            $invoice->refresh();
            if ((float) $invoice->due_amount <= 0 && $invoice->client && $invoice->client->status !== 'active') {
                $invoice->client->update(['status' => 'active']);
                $this->mikroTikService->toggleClientSecret($invoice->client, true, $request->user());
            }

            return back()
                ->with('success', "Bill Received! Receipt #{$payment->receipt_number} of ৳".number_format((float) $payment->amount, 2).' recorded successfully.');
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function receipt(Request $request, Payment $payment): View
    {
        if ($request->user()?->isPopUser() && (int) $payment->client?->pop_id !== (int) ($request->user()->activePop()?->id ?? 0)) {
            abort(403, 'Unauthorized receipt access.');
        }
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
