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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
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

    protected function isAdminUser(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasRole')) {
            if ($user->hasRole('super_admin')) {
                return true;
            }
            if ($user->hasRole('admin')) {
                return true;
            }
        }

        $roleName = strtolower((string) ($user->role?->name ?? ''));

        return in_array($roleName, ['super_admin', 'admin', 'administrator'], true);
    }

    protected function resolveLoggedInEmployeeId(?User $user): ?int
    {
        if (! $user) {
            return null;
        }

        if (! Schema::hasTable('employees')) {
            return null;
        }

        if (Schema::hasColumn('employees', 'user_id')) {
            $empId = Employee::where('user_id', $user->id)->value('id');
            if ($empId) {
                return (int) $empId;
            }
        }

        if (Employee::whereKey($user->id)->exists()) {
            return (int) $user->id;
        }

        return null;
    }

    protected function applyClientVisibilityScope(Builder $query, ?User $user): Builder
    {
        if ($this->isAdminUser($user)) {
            return $query;
        }

        $employeeId = $this->resolveLoggedInEmployeeId($user);

        if (! $employeeId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('assigned_technician_id', $employeeId);
    }

    protected function ensureEmployeeAccess(?User $user, Client $client): void
    {
        if ($this->isAdminUser($user)) {
            return;
        }

        $employeeId = $this->resolveLoggedInEmployeeId($user);

        if (! $employeeId) {
            abort(403, 'You are not authorized to view or modify this client.');
        }

        if ((int) $client->assigned_technician_id !== $employeeId) {
            abort(403, 'You are not authorized to view or modify this client.');
        }
    }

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
        if (empty($rawId)) {
            return null;
        }

        if (! is_numeric($rawId)) {
            return null;
        }

        $id = (int) $rawId;

        if (! Schema::hasTable('employees')) {
            return null;
        }

        if (Employee::whereKey($id)->exists()) {
            return $id;
        }

        if (Schema::hasColumn('employees', 'user_id')) {
            $existingByUser = Employee::where('user_id', $id)->value('id');
            if ($existingByUser) {
                return (int) $existingByUser;
            }
        }

        $staffUser = Schema::hasTable('users') ? User::find($id) : null;
        if (! $staffUser) {
            return null;
        }

        $rawPhone = trim((string) ($staffUser->phone ?? ''));

        $payload = [
            'user_id' => $staffUser->id,
            'employee_code' => 'EMP-'.$staffUser->id,
            'name' => $staffUser->name,
            'email' => $staffUser->email ?: ('staff'.$staffUser->id.'@smartisp.local'),
            'phone' => $rawPhone !== '' ? $rawPhone : '01700000000',
            'department' => 'Technical',
            'designation' => 'Staff',
            'joining_date' => now()->toDateString(),
            'salary' => 0,
            'basic_salary' => 0,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $columns = Schema::getColumns('employees');
        $validColumnNames = [];
        foreach ($columns as $col) {
            $colName = $col['name'];
            $validColumnNames[] = $colName;

            if ($colName === 'id' or array_key_exists($colName, $payload)) {
                continue;
            }

            if (! ($col['nullable'] ?? true) and ($col['default'] ?? null) === null) {
                $type = strtolower((string) ($col['type_name'] ?? $col['type'] ?? ''));
                if (str_contains($type, 'int') or str_contains($type, 'dec') or str_contains($type, 'float') or str_contains($type, 'num') or str_contains($type, 'real')) {
                    $payload[$colName] = 0;
                } elseif (str_contains($type, 'date') or str_contains($type, 'time')) {
                    $payload[$colName] = now()->toDateString();
                } else {
                    $payload[$colName] = 'General';
                }
            }
        }

        $insertData = array_intersect_key($payload, array_flip($validColumnNames));

        return (int) DB::table('employees')->insertGetId($insertData);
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

    protected function generateNextCustomerCode(): string
    {
        $existingCodes = Client::whereNotNull('customer_id')
            ->pluck('customer_id')
            ->map(function ($val) {
                $clean = preg_replace('/\D+/', '', (string) $val);

                return $clean !== '' ? (int) $clean : 0;
            })
            ->filter(fn ($num) => $num > 0)
            ->all();

        $nextNumber = ! empty($existingCodes) ? (max($existingCodes) + 1) : 1;

        while (Client::where('customer_id', (string) $nextNumber)->exists()) {
            $nextNumber++;
        }

        return (string) $nextNumber;
    }

    protected function extractProfileNames($raw): array
    {
        $found = [];
        if (is_array($raw)) {
            foreach ($raw as $item) {
                if (is_array($item)) {
                    $val = $item['name'] ?? ($item['profile'] ?? '');
                } elseif (is_object($item)) {
                    $val = $item->name ?? ($item->profile ?? '');
                } else {
                    $val = (string) $item;
                }
                if (trim((string) $val) !== '') {
                    $found[] = trim((string) $val);
                }
            }
        } elseif (is_string($raw) and trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $this->extractProfileNames($decoded);
            }
            foreach (explode(',', $raw) as $part) {
                if (trim($part) !== '') {
                    $found[] = trim($part);
                }
            }
        }

        return $found;
    }

    protected function getServerProfiles(?Server $server, ?User $actor = null): array
    {
        $profiles = [];

        if ($server) {
            foreach (['ppp_profiles', 'profiles', 'mikrotik_profiles', 'available_profiles'] as $attr) {
                if (isset($server->{$attr})) {
                    $profiles = array_merge($profiles, $this->extractProfileNames($server->{$attr}));
                }
            }

            try {
                foreach (['getServerPppProfiles', 'getPppProfiles', 'getProfiles', 'listPppProfiles', 'fetchPppProfiles', 'fetchProfiles'] as $method) {
                    if (method_exists($this->mikroTikService, $method)) {
                        $remote = $this->mikroTikService->{$method}($server, $actor);
                        $profiles = array_merge($profiles, $this->extractProfileNames($remote));
                        break;
                    }
                }

                if (empty($profiles) and method_exists($this->mikroTikService, 'runCommand')) {
                    $response = $this->mikroTikService->runCommand($server, '/ppp/profile/print', [], $actor);
                    $profiles = array_merge($profiles, $this->extractProfileNames($response));
                }
            } catch (Throwable) {
                // Keep whatever server profiles were already found
            }

            if (Schema::hasColumn('packages', 'server_id')) {
                $serverPkgProfiles = Package::where('server_id', $server->id)
                    ->whereNotNull('mikrotik_profile')
                    ->where('mikrotik_profile', '!=', '')
                    ->pluck('mikrotik_profile')
                    ->all();
                $profiles = array_merge($profiles, $serverPkgProfiles);
            }
        }

        if (empty($profiles) and Schema::hasTable('packages') and Schema::hasColumn('packages', 'mikrotik_profile')) {
            $configuredProfiles = Package::whereNotNull('mikrotik_profile')
                ->where('mikrotik_profile', '!=', '')
                ->pluck('mikrotik_profile')
                ->all();
            $profiles = array_merge($profiles, $configuredProfiles);
        }

        return array_values(array_unique(array_filter(array_map('trim', $profiles))));
    }

    public function serverProfiles(Request $request, Server $server): JsonResponse
    {
        return response()->json([
            'profiles' => $this->getServerProfiles($server, $request->user()),
        ]);
    }

    protected function checkPppoeSecretExistsInMikroTik(Server $server, string $username, ?User $actor): bool
    {
        if (method_exists($this->mikroTikService, 'secretExists')) {
            return (bool) $this->mikroTikService->secretExists($server, $username, $actor);
        }

        if (method_exists($this->mikroTikService, 'pppoeSecretExists')) {
            return (bool) $this->mikroTikService->pppoeSecretExists($username, $actor);
        }

        try {
            if (method_exists($this->mikroTikService, 'getSecret')) {
                $secret = $this->mikroTikService->getSecret($username, $actor);

                return ! empty($secret);
            }

            if (method_exists($this->mikroTikService, 'runCommand')) {
                $res = $this->mikroTikService->runCommand($server, '/ppp/secret/print', ['?name' => $username], $actor);
                if (is_array($res) and count($res) > 0) {
                    return true;
                }
            }
        } catch (Throwable) {
            // Ignore API query error
        }

        return false;
    }

    protected function getActiveCallerIdFromMikroTik(Server $server, string $username, ?User $actor): ?string
    {
        try {
            if (method_exists($this->mikroTikService, 'getActiveSecretCallerId')) {
                $mac = $this->mikroTikService->getActiveSecretCallerId($server, $username, $actor);

                return $mac ? trim((string) $mac) : null;
            }

            if (method_exists($this->mikroTikService, 'getActivePppoeClientMac')) {
                $mac = $this->mikroTikService->getActivePppoeClientMac($username, $actor);

                return $mac ? trim((string) $mac) : null;
            }

            if (method_exists($this->mikroTikService, 'runCommand')) {
                $response = $this->mikroTikService->runCommand($server, '/ppp/active/print', ['?name' => $username], $actor);
                if (is_array($response) and ! empty($response[0]['caller-id'])) {
                    return trim((string) $response[0]['caller-id']);
                }
            }
        } catch (Throwable) {
            // Ignore lookup error
        }

        return null;
    }

    protected function pushPppoeSecretToMikroTik(Client $client, Package $package, ?string $mikrotikProfile, ?string $remoteAddress, ?User $actor): array
    {
        if (! $client->server_id) {
            return ['ok' => false, 'reason' => 'No server selected'];
        }

        $server = Server::find($client->server_id);
        if (! $server) {
            return ['ok' => false, 'reason' => 'Selected server not found'];
        }

        if ($this->checkPppoeSecretExistsInMikroTik($server, $client->pppoe_username, $actor)) {
            return ['ok' => false, 'exists' => true, 'reason' => 'User already exists in MikroTik Router'];
        }

        $profile = trim((string) ($mikrotikProfile ?: ($package->mikrotik_profile ?: ($server->default_profile ?? 'default'))));
        $isActive = strtolower((string) $client->status) === 'active';

        $secretPayload = [
            'server_id' => $server->id,
            'server' => $server,
            'name' => $client->pppoe_username,
            'password' => $client->pppoe_password,
            'service' => 'pppoe',
            'profile' => $profile,
            'caller-id' => '',
            'remote-address' => $remoteAddress ?: null,
            'remote_address' => $remoteAddress ?: null,
            'disabled' => $isActive ? 'no' : 'yes',
            'comment' => 'Code:'.$client->customer_id.' - '.$client->name,
        ];

        $candidateMethods = [
            'addPppoeSecret',
            'createPppoeSecret',
            'syncPppoeSecret',
            'upsertPppoeClient',
            'createClientSecret',
        ];

        foreach ($candidateMethods as $method) {
            if (method_exists($this->mikroTikService, $method)) {
                $this->mikroTikService->{$method}($client, $secretPayload, $actor);

                return ['ok' => true, 'reason' => ''];
            }
        }

        if (method_exists($this->mikroTikService, 'runCommand')) {
            $params = [
                'name' => $client->pppoe_username,
                'password' => $client->pppoe_password,
                'service' => 'pppoe',
                'profile' => $profile,
                'disabled' => $isActive ? 'no' : 'yes',
                'comment' => 'Code:'.$client->customer_id.' - '.$client->name,
            ];
            if (! empty($remoteAddress)) {
                $params['remote-address'] = trim($remoteAddress);
            }
            $this->mikroTikService->runCommand($server, '/ppp/secret/add', $params, $actor);

            return ['ok' => true, 'reason' => ''];
        }

        if (method_exists($this->mikroTikService, 'toggleClientSecret')) {
            $this->mikroTikService->toggleClientSecret($client, $isActive, $actor);

            return ['ok' => true, 'reason' => ''];
        }

        return ['ok' => false, 'reason' => 'No PPPoE secret method found in MikroTikService'];
    }

    protected function syncLiveConnectionState(Client $client, ?User $actor): void
    {
        if (! $client->server_id or empty($client->pppoe_username)) {
            return;
        }

        $server = Server::find($client->server_id);
        if (! $server) {
            return;
        }

        $activeMac = $this->getActiveCallerIdFromMikroTik($server, $client->pppoe_username, $actor);

        if ($activeMac !== null and $activeMac !== '') {
            $updates = ['mac_address' => $activeMac];
            if (Schema::hasColumn('clients', 'mikrotik_status')) {
                $updates['mikrotik_status'] = 'active';
            }
            if (Schema::hasColumn('clients', 'online_status')) {
                $updates['online_status'] = 'online';
            }
            $client->update($updates);
        } else {
            $updates = [];
            if (Schema::hasColumn('clients', 'mac_address')) {
                $updates['mac_address'] = null;
            }
            if (Schema::hasColumn('clients', 'mikrotik_status')) {
                $updates['mikrotik_status'] = 'offline';
            }
            if (Schema::hasColumn('clients', 'online_status')) {
                $updates['online_status'] = 'offline';
            }
            if (! empty($updates)) {
                $client->update($updates);
            }
        }
    }

    public function index(Request $request): View|StreamedResponse
    {
        $currentUser = $request->user();
        $baseQuery = $this->applyClientVisibilityScope(Client::query(), $currentUser);

        $query = (clone $baseQuery)
            ->with(['user', 'package', 'pop', 'server'])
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

        if ($serverId = $request->string('server_id')->toString()) {
            $query->where('server_id', $serverId);
        }

        if ($popId = $request->string('pop_id')->toString()) {
            $query->where('pop_id', $popId);
        }

        $exportType = $request->get('export');
        if ($exportType === 'csv' or $exportType === 'excel') {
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
            'running_clients' => (clone $baseQuery)->where('status', '!=', 'left')->count(),
            'new_clients' => (clone $baseQuery)->where('status', '!=', 'left')
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count(),
            'renewed_clients' => (clone $baseQuery)->where('status', 'active')
                ->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count(),
            'waiver_clients' => (clone $baseQuery)->where('is_waiver', true)->count(),
            'active_clients' => (clone $baseQuery)->where('status', 'active')->count(),
            'inactive_clients' => (clone $baseQuery)->whereIn('status', ['inactive', 'suspended'])->count(),
            'left_clients' => (clone $baseQuery)->where('status', 'left')->count(),
            'total_clients' => (clone $baseQuery)->count(),
        ];

        $clients = $query->latest('id')->paginate(25)->withQueryString();
        $packages = Package::where('status', 'active')->orderBy('monthly_price')->get();
        $servers = Server::orderBy('name')->get();
        $pops = Pop::orderBy('name')->get();
        $employees = $this->getEmployeeOptions();
        $zones = $this->getZoneOptions();

        return view('clients.index', compact('clients', 'packages', 'servers', 'pops', 'employees', 'zones', 'stats'));
    }

    public function leftClients(Request $request): View
    {
        $clients = $this->applyClientVisibilityScope(Client::query(), $request->user())
            ->with(['user', 'package', 'pop'])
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
        $nextCustomerId = $this->generateNextCustomerCode();

        $oldServerId = old('server_id');
        $selectedServer = null;
        if (! empty($oldServerId) and is_numeric($oldServerId)) {
            $selectedServer = $servers->firstWhere('id', (int) $oldServerId);
        }
        if (! $selectedServer) {
            $selectedServer = $servers->first();
        }

        $serverProfilesById = [];
        foreach ($servers as $srv) {
            $serverProfilesById[$srv->id] = $this->getServerProfiles($srv, $request->user());
        }

        $mikrotikProfiles = $selectedServer
            ? ($serverProfilesById[$selectedServer->id] ?? [])
            : $this->getServerProfiles(null, $request->user());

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
            'serverProfilesById',
            'nextCustomerId',
            'prefill'
        ));
    }

    public function edit(Request $request, Client $client): View
    {
        $this->ensureEmployeeAccess($request->user(), $client);

        $client->load(['user', 'package', 'pop', 'server']);
        $packages = Package::where('status', 'active')->orderBy('monthly_price')->get();
        $pops = Pop::orderBy('name')->get();
        $zones = $this->getZoneOptions();
        $servers = Server::orderBy('name')->get();
        $employees = $this->getEmployeeOptions();
        $mikrotikProfiles = $this->getServerProfiles($client->server, $request->user());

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
            'customer_id' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'nid_number' => ['nullable', 'string', 'max:50'],
            'area' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'server_id' => ['nullable'],
            'connection_type' => ['required', 'string', 'max:50'],
            'remote_address' => ['nullable', 'string', 'max:60'],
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

        $syncedToServer = false;
        $syncNote = '';
        $client = null;

        try {
            DB::beginTransaction();

            $package = Package::findOrFail($data['package_id']);
            $customerCode = $this->generateNextCustomerCode();

            $user = null;
            if (! empty($data['email'])) {
                $user = User::where('email', $data['email'])->first();
            }

            if (! $user) {
                $baseUsername = Str::slug($data['pppoe_username'] ?: ('client-'.$customerCode), '-');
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

            $serverId = null;
            if (! empty($data['server_id']) and is_numeric($data['server_id']) and Server::whereKey((int) $data['server_id'])->exists()) {
                $serverId = (int) $data['server_id'];
            }

            $pop = (! empty($data['pop_id']) and is_numeric($data['pop_id'])) ? Pop::find((int) $data['pop_id']) : null;
            if (! $pop and ! empty($data['zone'])) {
                $pop = Pop::where('name', $data['zone'])->first();
            }
            $subZoneLabel = $data['sub_zone'] ?? ((! empty($data['pop_id']) and ! is_numeric($data['pop_id'])) ? $data['pop_id'] : null);
            $zoneName = $data['zone'] ?: ($pop?->name ?? 'General');
            $areaName = $data['area'] ?? $subZoneLabel;

            $rawTechId = $data['assigned_technician_id'] ?? null;
            if (empty($rawTechId) and ! $this->isAdminUser($request->user())) {
                $rawTechId = $request->user()?->id;
            }
            $technicianId = $this->resolveValidTechnicianId($rawTechId);

            $rawPhone = isset($data['phone']) ? trim((string) $data['phone']) : '';
            $phoneValue = $rawPhone !== '' ? $rawPhone : '01700000000';

            $client = Client::create([
                'user_id' => $user->id,
                'customer_id' => $customerCode,
                'name' => $data['name'],
                'phone' => $phoneValue,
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

            try {
                $this->billingService->generateMonthlyInvoices(now()->format('Y-m'), $client->id, $request->user());
            } catch (Throwable) {
                // Ignore duplicate invoice if already created
            }

            ActivityLogger::log('client.created', "Created client {$client->name} (Code #{$client->customer_id})", $client);

            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($client and $client->server_id and strcasecmp($client->connection_type, 'PPPoE') === 0) {
            try {
                $res = $this->pushPppoeSecretToMikroTik(
                    $client,
                    $package,
                    $data['mikrotik_profile'] ?? null,
                    $data['remote_address'] ?? null,
                    $request->user()
                );
                $syncedToServer = $res['ok'];

                if ($syncedToServer) {
                    $this->syncLiveConnectionState($client, $request->user());
                }

                if (! $syncedToServer and ! empty($res['reason'])) {
                    $syncNote = ! empty($res['exists'])
                        ? ' (User already exists in MikroTik Router)'
                        : ' (Server PPPoE sync note: '.$res['reason'].')';
                }
            } catch (Throwable $syncError) {
                $syncNote = ' (Server PPPoE sync note: '.$syncError->getMessage().')';
            }
        }

        $serverMsg = $syncedToServer ? ' PPPoE synced to server.' : $syncNote;

        return redirect()->route('clients.index')
            ->with('success', "Client {$client->name} (Code #{$client->customer_id}) added successfully.{$serverMsg}");
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $this->ensureEmployeeAccess($request->user(), $client);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'nid_number' => ['nullable', 'string', 'max:50'],
            'area' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'server_id' => ['nullable'],
            'connection_type' => ['nullable', 'string', 'max:50'],
            'remote_address' => ['nullable', 'string', 'max:60'],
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

        $serverId = $client->server_id;
        if (! empty($data['server_id']) and is_numeric($data['server_id']) and Server::whereKey((int) $data['server_id'])->exists()) {
            $serverId = (int) $data['server_id'];
        }

        $popId = $client->pop_id;
        if (! empty($data['pop_id']) and is_numeric($data['pop_id']) and Pop::whereKey((int) $data['pop_id'])->exists()) {
            $popId = (int) $data['pop_id'];
        }

        $technicianId = array_key_exists('assigned_technician_id', $data)
            ? $this->resolveValidTechnicianId($data['assigned_technician_id'])
            : $client->assigned_technician_id;

        $rawPhone = isset($data['phone']) ? trim((string) $data['phone']) : '';
        $phoneValue = $rawPhone !== '' ? $rawPhone : ($client->phone ?: '01700000000');

        $client->update([
            'name' => $data['name'],
            'phone' => $phoneValue,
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

        $syncNote = '';
        if ($client->server_id and strcasecmp((string) $client->connection_type, 'PPPoE') === 0 and $client->package) {
            try {
                $res = $this->pushPppoeSecretToMikroTik(
                    $client,
                    $client->package,
                    $data['mikrotik_profile'] ?? ($client->package->mikrotik_profile ?: ($client->server->default_profile ?? 'default')),
                    $data['remote_address'] ?? null,
                    $request->user()
                );
                if (! $res['ok'] and ! empty($res['reason'])) {
                    $syncNote = ! empty($res['exists'])
                        ? ' (User already exists in MikroTik Router)'
                        : ' (MikroTik sync note: '.$res['reason'].')';
                }
                $this->syncLiveConnectionState($client, $request->user());
            } catch (Throwable) {
                // Ignore MikroTik sync error during update
            }
        }

        ActivityLogger::log('client.updated', "Updated client {$client->name} (Code #{$client->customer_id})", $client);

        return redirect()->route('clients.index')
            ->with('success', "Client {$client->name} updated successfully.{$syncNote}");
    }

    public function destroy(Request $request, Client $client): RedirectResponse
    {
        $this->ensureEmployeeAccess($request->user(), $client);

        $name = $client->name;
        ActivityLogger::log('client.deleted', "Deleted client {$name} (Code #{$client->customer_id})", $client);
        $client->delete();

        return redirect()->route('clients.index')
            ->with('success', "Client {$name} removed successfully.");
    }
}
