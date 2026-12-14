<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Employee;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Role;
use App\Models\Server;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\BillingService;
use App\Services\MikroTikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ClientController extends Controller
{
    public function __construct(
        protected BillingService $billingService,
        protected MikroTikService $mikroTikService
    ) {}

    protected function getEmployeeOptions()
    {
        $employees = Employee::where('status', 'active')->orderBy('name')->get();

        if ($employees->isEmpty()) {$employees = Employee::orderBy('name')->get();
        }

        if ($employees->isEmpty()) {$employees = User::whereHas('role', fn ($q) =>$q->where('name', '!=', 'customer'))
                ->orderBy('name')
                ->get()
                ->map(function ($u) {$emp = new Employee();
                    $emp->id =$u->id;
                    $emp->name =$u->name;
                    $emp->designation = 'Staff';

                    return $emp;
                });
        }

        return $employees;
    }

    protected function getZoneOptions(): array
    {
        $popNames = Pop::orderBy('name')->pluck('name')->filter()->all();$clientZones = Client::whereNotNull('zone')->where('zone', '!=', '')->distinct()->pluck('zone')->all();

        return array_values(array_unique(array_merge($popNames,$clientZones)));
    }

    public function index(Request $request): View|StreamedResponse
    {
        $query = Client::with(['user', 'package', 'pop', 'server'])
            ->where('status', '!=', 'left');

        if ($search = $request->string('search')->trim()->toString()) {$query->where(function ($q) use ($search) {
                $q->where('name', 'like', "\%{$search}%")
                    ->orWhere('customer_id', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('pppoe_username', 'like', "%{$search}%")
                    ->orWhere('zone', 'like', "%{$search}%");
            });
        }

        if ($status =$request->string('status')->toString()) {
            $query->where('status',$status);
        }

        if ($zone =$request->string('zone')->toString()) {
            $query->where('zone',$zone);
        }

        if ($packageId =$request->string('package_id')->toString()) {
            $query->where('package_id',$packageId);
        }

        if ($request->get('export') === 'csv' || $request->get('export') === 'excel') {$rows = (clone $query)->latest('id')->get();$filename = 'clients-list-'.now()->format('Y-m-d').'.csv';

            return response()->streamDownload(function () use ($rows) {$handle = fopen('php://output', 'w');
                fputcsv($handle, [
                    'C.Code', 'UserName', 'Client Name', 'Mobile', 'Zone', 'Area',
                    'Package', 'Monthly Bill', 'Status', 'Joining Date',
                ]);
                foreach ($rows as$c) {
                    fputcsv($handle, [$c->customer_id,
                        $c->pppoe_username ?: ($c->user?->username ?? $c->customer_id),$c->name,
                        $c->phone,$c->zone,
                        $c->area,$c->package?->name ?? '-',
                        $c->monthly_fee,
                        $c->status,$c->installation_date,
                    ]);
                }
                fclose($handle);
            }, $filename);
        }

        $stats = [
            'running_clients' => Client::where('status', '!=', 'left')->count(),
            'new_clients' => Client::where('status', '!=', 'left')
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count(),
            'renewed_clients' => Client::where('status', 'active')
                ->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count(),
            'waiver_clients' => Client::where('is_waiver', true)->count(),
            'active_clients' => Client::where('status', 'active')->count(),
            'inactive_clients' => Client::whereIn('status', ['inactive', 'suspended'])->count(),
            'left_clients' => Client::where('status', 'left')->count(),
            'total_clients' => Client::count(),
        ];

        $clients = $query->latest('id')->paginate(25)->withQueryString();$packages = Package::where('status', 'active')->orderBy('monthly_price')->get();
        $zones =$this->getZoneOptions();

        return view('clients.index', compact('clients', 'packages', 'zones', 'stats'));
    }

    public function leftClients(Request $request): View
    {
        $clients = Client::with(['user', 'package', 'pop'])
            ->where('status', 'left')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('clients.left', compact('clients'));
    }

    public function create(Request $request): View
    {
        $packages = Package::where('status', 'active')->orderBy('monthly_price')->get();$pops = Pop::orderBy('name')->get();
        $zones =$this->getZoneOptions();
        $servers = Server::orderBy('name')->get();$employees = $this->getEmployeeOptions();$mikrotikProfiles = Package::whereNotNull('mikrotik_profile')
            ->where('mikrotik_profile', '!=', '')
            ->distinct()
            ->pluck('mikrotik_profile')
            ->values()
            ->all();

        $prefill = [
            'request_id' => $request->get('request_id'),
            'name' => $request->get('name'),
            'phone' => $request->get('phone'),
            'email' => $request->get('email'),
            'address' => $request->get('address'),
            'zone' => $request->get('zone'),
            'package_id' => $request->get('package_id'),
        ];

        return view('clients.create', compact(
            'packages',
            'pops',
            'zones',
            'servers',
            'employees',
            'mikrotikProfiles',
            'prefill'
        ));
    }

    public function edit(Client $client): View
    {
        $client->load(['user', 'package', 'pop', 'server']);
        $packages = Package::where('status', 'active')->orderBy('monthly_price')->get();$pops = Pop::orderBy('name')->get();
        $zones =$this->getZoneOptions();
        $servers = Server::orderBy('name')->get();$employees = $this->getEmployeeOptions();$mikrotikProfiles = Package::whereNotNull('mikrotik_profile')
            ->where('mikrotik_profile', '!=', '')
            ->distinct()
            ->pluck('mikrotik_profile')
            ->values()
            ->all();

        return view('clients.edit', compact(
            'client',
            'packages',
            'pops',
            'zones',
            'servers',
            'employees',
            'mikrotikProfiles'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data =$request->validate([
            'customer_id' => ['nullable', 'string', 'max:50', 'unique:clients,customer_id'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'nid_number' => ['nullable', 'string', 'max:50'],
            'area' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'server_id' => ['nullable', 'exists:servers,id'],
            'connection_type' => ['required', 'string', 'max:50'],
            'pop_id' => ['nullable'],
            'sub_zone' => ['nullable', 'string', 'max:120'],
            'zone' => ['nullable', 'string', 'max:120'],
            'package_id' => ['required', 'exists:packages,id'],
            'mikrotik_profile' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'string', 'max:30'],
            'pppoe_username' => ['required', 'string', 'max:120'],
            'pppoe_password' => ['required', 'string', 'max:120'],
            'installation_date' => ['nullable', 'date'],
            'monthly_fee' => ['required', 'numeric', 'min:0'],
            'subscription_start_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'is_waiver' => ['nullable', 'boolean'],
            'assigned_technician_id' => ['nullable', 'integer'],
        ]);

        try {
            DB::beginTransaction();

            $package = Package::findOrFail($data['package_id']);
            $customerCode =$data['customer_id'] ?: ('ISP-'.str_pad((string) ((Client::max('id') ?? 1000) + 1), 4, '0', STR_PAD_LEFT));

            $user = User::where('email',$data['email'] ?? '')->first();
            if (! $user) {
                $baseUsername = Str::slug($data['pppoe_username'] ?: $customerCode, '-');$username = $baseUsername !== '' ?$baseUsername : Str::lower(Str::random(8));
                if (User::where('username', $username)->exists()) {$username .= '-'.Str::lower(Str::random(3));
                }

                $customerRoleId = Role::where('name', 'customer')->value('id')
                    ?? Role::value('id');

                $user = User::create([
                    'role_id' => $customerRoleId,
                    'name' => $data['name'],
                    'username' => $username,
                    'email' => $data['email'] ?: ($username.'@client.local'),
                    'password' => Hash::make($data['pppoe_password']),
                    'status' => $data['status'] === 'active' ? 'active' : 'inactive',
                ]);
            }

            $pop = (! empty($data['pop_id'])
