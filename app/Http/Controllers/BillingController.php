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
        $currentMonth =$request->string('billing_month')->toString() ?: now()->format('Y-m');

        // Auto-generate package-wise monthly bills for active clients if not yet generated
        if (Client::where('status', 'active')->where('is_waiver', false)->exists()) {
            try {
                $this->billingService->generateMonthlyInvoices($currentMonth, null,$request->user());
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
            'payments' => fn ($q) =>$q->latest('payment_date'),
        ]);

        if ($search = $request->string('search')->trim()->toString()) {$query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "\%{$search}%")
                    ->orWhereHas('client', function ($cq) use ($search) {
                        $cq->where('name', 'like', "\%{$search}%")
                            ->orWhere('customer_id', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('pppoe_username', 'like', "%{$search}%")
                            ->orWhere('ip_address', 'like', "%{$search}%");
                    });
            });
        }

        if ($status =$request->string('status')->toString()) {
            if ($status === 'due') {$query->whereIn('status', ['unpaid', 'partial', 'overdue']);
            } else {
                $query->where('status',$status);
            }
        }

        if ($month =$request->string('billing_month')->toString()) {
            $query->where('billing_month',$month);
        }

        if ($popId =$request->string('pop_id')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('pop_id',$popId));
        }

        if ($subZone =$request->string('sub_zone')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('area', 'like', "\%{$subZone}%"));
        }

        if ($serverId =$request->string('server_id')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('server_id',$serverId));
        }

        if ($packageId =$request->string('package_id')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('package_id',$packageId));
        }

        if ($profileFilter = $request->string('profile_filter')->toString()) {$query->whereHas('client.package', fn ($pq) =>$pq->where('mikrotik_profile', $profileFilter)->orWhere('name',$profileFilter));
        }

        if ($mikrotikStatus =$request->string('mikrotik_status')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('status',$mikrotikStatus));
        }

        if ($connType =$request->string('connection_type')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('connection_type',$connType));
        }

        if ($empId =$request->string('employee_id')->toString()) {
            $query->whereHas('client', fn ($cq) => $cq->where('assigned_technician_id',$empId));
        }

        if ($fromEx =$request->string('from_ex_date')->toString()) {
            $query->whereDay('due_date', '>=', (int)$fromEx);
        }

        if ($toEx =$request->string('to_ex_date')->toString()) {
            $query->whereDay('due_date', '<=', (int)$toEx);
        }

        if ($fromDate =$request->string('from_date')->toString()) {
            $query->whereDate('due_date', '>=',$fromDate);
        }

        if ($toDate =$request->string('to_date')->toString()) {
            $query->whereDate('due_date', '<=',$toDate);
        }

        if ($request->get('export') === 'excel') {$rows = (clone $query)->latest('invoice_date')->latest('id')->get();$filename = 'billing-list-'.now()->format('Y-m-d').'.csv';

            return response()->streamDownload(function () use ($rows) {$handle = fopen('php://output', 'w');
                fputcsv($handle, [
                    'C.Code', 'ID/IP', 'Cus. Name', 'MobileNumber', 'Zone', 'Cus. Type',
                    'Conn. Type', 'R.Address', 'Package', 'Speed', 'Ex.Date',
                    'M.Bill', 'Received', 'VAT', 'BalanceDue', 'Advance', 'PaymentDate', 'Server', 'M.Status', 'B.Status',
                ]);
                foreach ($rows as$inv) {
                    $c =$inv->client;
                    $pkg = $inv->subscription?->package ?? $c?->package;
                    $lastPay =$inv->payments->first();
                    fputcsv($handle, [$c?->customer_id,
                        $c?->pppoe_username ?? $c?->user?->username ?? $c?->customer_id,
                        $c?->name,
                        $c?->phone,
                        $c?->zone ?: ($c?->pop?->name ?? 'MIRPUR-1'),
                        'Home',
                        $c?->connection_type ?? 'Optical Fiber',
                        $c?->ip_address ?? '-',
                        $pkg ? "{$pkg->name} (".number_format((float) $pkg->monthly_price, 0).')' : '-',$pkg?->mikrotik_profile ?: ($pkg ? $pkg->download_speed_mbps.'Mbps' : '-'),
                        $inv->due_date?->format('d') ?? '10',$inv->total_amount,
                        $inv->paid_amount,$inv->tax_amount ?? 0,
                        $inv->due_amount, 0,$lastPay?->payment_date?->format('M-d-Y') ?? '-',
                        $c?->server?->name ?? 'Main',
                        ucfirst($c?->status ?? 'active'),
                        strtoupper($inv->status),
                    ]);
                }
                fclose($handle);
            }, $filename);
        }

        $perPage = in_array((int) $request->get('per_page'), [15, 25, 50, 100]) ? (int)$request->get('per_page') : 100;
        $invoices = $query->latest('invoice_date')->latest('id')->paginate($perPage)->withQueryString();

        $clientIds =$invoices->pluck('client_id')->filter()->unique()->all();
        $clientTotalDues = Invoice::whereIn('client_id',$clientIds)
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->selectRaw('client_id, SUM(due_amount) as total_due')
            ->groupBy('client_id')
            ->pluck('total_due', 'client_id');

        $summary = [
            'paid_clients' => Invoice::where('
