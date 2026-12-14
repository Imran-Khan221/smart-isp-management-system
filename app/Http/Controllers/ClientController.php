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
use Illuminate\Support\Facades\Schema;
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

        if ($employees->isEmpty()) {
            $employees = Employee::orderBy('name')->get();
        }

        if ($employees->isEmpty()) {
            $employees = User::whereHas('role', function ($q) {
                $q->where('name', '!=', 'customer');
            })
                ->orderBy('name')
                ->get()
                ->map(function ($u) {
                    $emp = new Employee();
                    $emp->id = $u->id;
                    $emp->name = $u->name;
                    $emp->designation = 'Staff';

                    return $emp;
                });
        }

        return $employees;
    }

    protected function resolveValidTechnicianId($rawId): ?int
    {
        if (empty($rawId) || ! is_numeric($rawId)) {
            return null;
        }

        $id = (int) $rawId;

        if (Schema::hasTable('employees') && Employee::whereKey($id)->exists()) {
            return $id;
        }

        if (Schema::hasTable('users') && User::whereKey($id)->exists()) {
            $emp = Employee::firstOrCreate(
                ['id' => $id],
                [
                    'name' => User::find($id)?->name ?? 'Staff',
                    'designation' => 'Staff',
                    'status' => 'active',
                ]
            );

            return $emp->id;
        }

        return null;
    }

    protected function getZoneOptions(): array
    {
        $popNames = Pop::orderBy('name')->pluck('name')->filter()->all();
        $clientZones = Client::whereNotNull('zone')
            ->where('zone', '!=', '')
            ->distinct()
            ->pluck('zone')
            ->all();

        return array_values(array_unique(array_merge($popNames, $clientZones)));
    }

    public function index(Request $request): View|StreamedResponse
    {
        $query = Client::with(['user', 'package', 'pop', 'server'])
            ->where('status', '!=', 'left');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('customer_id', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('pppoe_username', 'like', "%{$search}%")
                    ->orWhere('zone', 'like', "%{$search}%");
            });
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($zone = $request->string('zone')->toString()) {
            $query->where('zone', $zone);
        }

        if ($packageId = $request->string('package_id')->toString()) {
            $query->where('package_id', $packageId);
        }

        if ($request->get('export') === 'csv' || $request->get('export') === 'excel') {
            $rows = (clone $query)->latest('id')->get();
            $filename = 'clients-list-'.now()->format('Y-m-d').'.csv';

            return response()->streamDownload(function () use ($rows) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, [
                    'C.Code',
                    'UserName',
                    'Client Name',
                    'Mobile',
                    'Zone',
                    'Area',
                    'Package',
                    'Monthly Bill',
                    'Status',
                    'Joining Date',
                ]);
                foreach ($rows as $c) {
                    $username = $c->pppoe_username ?: ($c->user?->username ?? $c->customer_id);
                    fputcsv($handle, [
                        $c->customer_id,
                        $username,
                        $c->name,
                        $c->phone,
                        $c->zone,
                        $c->area,
                        $c->package?->name ?? '-',
                        $c->monthly_fee,
                        $c->status,
                        $c->installation_date,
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

        $clients = $query->latest('id')->paginate(25)->withQueryString();
        $packages = Package::where('status', 'active')->orderBy('monthly_price')->get();
        $zones = $this->getZoneOptions();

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
        $packages = Package::where('status', 'active')->orderBy('monthly_price')->get();
        $pops = Pop::orderBy('name')->get();
        $zones = $this->getZoneOptions();
        $servers = Server::orderBy('name')->get();
        $employees = $this->getEmployeeOptions();
        $mikrotikProfiles = Package::whereNotNull('mikrotik_profile')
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
        $packages = Package::where('status', 'active')->orderBy('monthly_price')->get();
        $pops = Pop::orderBy('name')->get();
        $zones = $this->getZoneOptions();
        $servers = Server::orderBy('name')->get();
        $employees = $this->getEmployeeOptions();
        $mikrotikProfiles = Package::whereNotNull('mikrotik_profile')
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
        $data = $request->validate([
            'customer_id' => ['nullable', 'string', 'max:50', 'unique:clients,customer_id'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'nid_number' => ['nullable', 'string', 'max:50'],
            'area' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'server_id' => ['nullable'],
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
            'assigned_technician_id' => ['nullable'],
        ]);

        try {
            DB::beginTransaction();

            $package = Package::findOrFail($data['package_id']);
            $nextNum = (Client::max('id') ?? 1000) + 1;
            $customerCode = $data['customer_id'] ?: ('ISP-'.str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT));

            $user = User::where('email', $data['email'] ?? '')->first();
            if (! $user) {
                $baseUsername = Str::slug($data['pppoe_username'] ?: $customerCode, '-');
                $username = $baseUsername !== '' ? $baseUsername : Str::lower(Str::random(8));
                if (User::where('username', $username)->exists()) {
                    $username .= '-'.Str::lower(Str::random(3));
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

            $serverId = (! empty($data['server_id']) && is_numeric($data['server_id']) && Server::whereKey((int) $data['server_id'])->exists())
                ? (int) $data['server_id']
                : null;

            $pop = (! empty($data['pop_id']) && is_numeric($data['pop_id'])) ? Pop::find((int) $data['pop_id']) : null;
            if (! $pop && ! empty($data['zone'])) {
                $pop = Pop::where('name', $data['zone'])->first();
            }
            $subZoneLabel = $data['sub_zone'] ?? ((! empty($data['pop_id']) && ! is_numeric($data['pop_id'])) ? $data['pop_id'] : null);
            $zoneName = $data['zone'] ?: ($pop?->name ?? 'General');
            $areaName = $data['area'] ?? $subZoneLabel;
            $technicianId = $this->resolveValidTechnicianId($data['assigned_technician_id'] ?? null);

            $client = Client::create([
                'user_id' => $user->id,
                'customer_id' => $customerCode,
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? $user->email,
                'nid_number' => $data['nid_number'] ?? null,
                'area' => $areaName,
                'address' => $data['address'] ?? null,
                'server_id' => $serverId,
                'connection_type' => $data['connection_type'],
                'pop_id' => $pop?->id,
                'zone' => $zoneName,
                'package_id' => $package->id,
                'status' => $data['status'] === 'active' ? 'active' : 'suspended',
                'pppoe_username' => $data['pppoe_username'],
                'pppoe_password' => $data['pppoe_password'],
                'installation_date' => $data['installation_date'] ?? now()->toDateString(),
                'monthly_fee' => $data['monthly_fee'],
                'is_waiver' => (bool) ($data['is_waiver'] ?? false),
                'assigned_technician_id' => $technicianId,
                'notes' => $data['notes'] ?? null,
            ]);

            if (! empty($data['mikrotik_profile']) && $package->mikrotik_profile !== $data['mikrotik_profile']) {
                $package->update(['mikrotik_profile' => $data['mikrotik_profile']]);
            }

            try {
                $this->billingService->generateMonthlyInvoices(now()->format('Y-m'), $client->id, $request->user());
            } catch (Throwable) {
                // Ignore duplicate invoice if already created
            }

            if ($client->server_id) {
                try {
                    $this->mikroTikService->toggleClientSecret($client, $client->status === 'active', $request->user());
                } catch (Throwable) {
                    // Ignore MikroTik sync error during save
                }
            }

            ActivityLogger::log('client.created', "Created client {$client->name} ({$client->customer_id})", $client);

            DB::commit();

            return redirect()->route('clients.index')
                ->with('success', "Client {$client->name} ({$client->customer_id}) added successfully.");
        } catch (Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'nid_number' => ['nullable', 'string', 'max:50'],
            'area' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'server_id' => ['nullable'],
            'connection_type' => ['nullable', 'string', 'max:50'],
            'pop_id' => ['nullable'],
            'sub_zone' => ['nullable', 'string', 'max:120'],
            'zone' => ['nullable', 'string', 'max:120'],
            'package_id' => ['nullable', 'exists:packages,id'],
            'mikrotik_profile' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'max:30'],
            'pppoe_username' => ['nullable', 'string', 'max:120'],
            'pppoe_password' => ['nullable', 'string', 'max:120'],
            'monthly_fee' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'assigned_technician_id' => ['nullable'],
        ]);

        $serverId = (! empty($data['server_id']) && is_numeric($data['server_id']) && Server::whereKey((int) $data['server_id'])->exists())
            ? (int) $data['server_id']
            : $client->server_id;

        $popId = (! empty($data['pop_id']) && is_numeric($data['pop_id']) && Pop::whereKey((int) $data['pop_id'])->exists())
            ? (int) $data['pop_id']
            : $client->pop_id;

        $technicianId = array_key_exists('assigned_technician_id', $data)
            ? $this->resolveValidTechnicianId($data['assigned_technician_id'])
            : $client->assigned_technician_id;

        $client->update([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? $client->phone,
            'email' => $data['email'] ?? $client->email,
            'nid_number' => $data['nid_number'] ?? $client->nid_number,
            'area' => $data['area'] ?? ($data['sub_zone'] ?? $client->area),
            'address' => $data['address'] ?? $client->address,
            'server_id' => $serverId,
            'connection_type' => $data['connection_type'] ?? $client->connection_type,
            'pop_id' => $popId,
            'zone' => $data['zone'] ?? $client->zone,
            'package_id' => $data['package_id'] ?? $client->package_id,
            'status' => $data['status'] ?? $client->status,
            'pppoe_username' => $data['pppoe_username'] ?? $client->pppoe_username,
            'pppoe_password' => $data['pppoe_password'] ?? $client->pppoe_password,
            'monthly_fee' => $data['monthly_fee'] ?? $client->monthly_fee,
            'assigned_technician_id' => $technicianId,
            'notes' => $data['notes'] ?? $client->notes,
        ]);

        if (! empty($data['mikrotik_profile']) && $client->package) {
            $client->package->update(['mikrotik_profile' => $data['mikrotik_profile']]);
        }

        ActivityLogger::log('client.updated', "Updated client {$client->name} ({$client->customer_id})", $client);

        return redirect()->route('clients.index')
            ->with('success', "Client {$client->name} updated successfully.");
    }

    public function destroy(Client $client): RedirectResponse
    {
        $name = $client->name;
        ActivityLogger::log('client.deleted', "Deleted client {$name} ({$client->customer_id})", $client);
        $client->delete();

        return redirect()->route('clients.index')
            ->with('success', "Client {$name} removed successfully.");
    }
}
