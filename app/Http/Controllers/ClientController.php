<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Employee;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Role;
use App\Models\Server;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\BillingService;
use App\Services\MikroTikService;
use App\Services\TariffService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ClientController extends Controller
{
    public function __construct(
        protected BillingService $billingService,
        protected MikroTikService $mikroTikService,
        protected TariffService $tariffService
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

    protected function hasRoleWideClientAccess(?User $user): bool
    {
        if ($this->isAdminUser($user)) {
            return true;
        }

        if (! $user || $user->isPopUser()) {
            return false;
        }

        if (is_array($user->role?->module_matrix) && ! empty($user->role->module_matrix)) {
            return $user->hasPermission('clients.view') || $user->hasPermission('clients.manage');
        }

        $roleName = strtolower((string) ($user->role?->name ?? ''));

        return $roleName !== '' && $roleName !== 'technician' && $user->hasPermission('clients.view');
    }

    protected function applyClientVisibilityScope(Builder $query, ?User $user): Builder
    {
        if ($this->hasRoleWideClientAccess($user)) {
            return $query;
        }

        if ($user?->isPopUser()) {
            $popId = $user->activePop()?->id;

            return $popId ? $query->where('pop_id', $popId) : $query->whereRaw('1 = 0');
        }

        $employeeId = $this->resolveLoggedInEmployeeId($user);

        if (! $employeeId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('assigned_technician_id', $employeeId);
    }

    protected function ensureEmployeeAccess(?User $user, Client $client): void
    {
        if ($this->hasRoleWideClientAccess($user)) {
            return;
        }

        if ($user?->isPopUser()) {
            $popId = $user->activePop()?->id;
            if (! $popId || (int) $client->pop_id !== (int) $popId) {
                abort(403, 'You are not authorized to view or modify clients outside your POP.');
            }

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
                $raw = trim((string) $val);

                return ctype_digit($raw) ? (int) $raw : 0;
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

        if (Schema::hasTable('packages') and Schema::hasColumn('packages', 'mikrotik_profile')) {
            $configuredProfiles = Package::whereNotNull('mikrotik_profile')
                ->where('mikrotik_profile', '!=', '')
                ->pluck('mikrotik_profile')
                ->all();
            $profiles = array_merge($profiles, $configuredProfiles);
        }

        if ($actor?->isPopUser() && ($activePop = $actor->activePop()) && ! empty($activePop->tariff_name)) {
            $tariff = $this->tariffService->findTariff($activePop->tariff_name);
            foreach (($tariff['items'] ?? []) as $tItem) {
                if (! empty($tItem['profile'])) {
                    $profiles[] = $tItem['profile'];
                }
            }
        }

        if (empty($profiles)) {
            $profiles[] = 'default';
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

        $profile = trim((string) ($mikrotikProfile ?: ''));
        if ($profile === '' && $client->pop) {
            $tariffTerms = $this->tariffService->resolvePackageForPop($client->pop, $package);
            $profile = trim((string) ($tariffTerms['mikrotik_profile'] ?? ''));
        }
        if ($profile === '') {
            $profile = trim((string) ($package->mikrotik_profile ?: ($server->default_profile ?? 'default')));
        }
        $isActive = strtolower((string) $client->status) === 'active';

        $secretPayload = [
            'server_id' => $server->id,
            'server' => $server,
            'name' => $client->pppoe_username,
            'password' => $client->pppoe_password_encrypted ?: '123456',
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
                $res = $this->mikroTikService->{$method}($client, $secretPayload, $actor);
                if (is_array($res) && array_key_exists('success', $res) && ! $res['success']) {
                    return ['ok' => false, 'reason' => $res['message'] ?? 'RouterOS API error'];
                }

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
        if (! $client->server_id || empty($client->pppoe_username)) {
            return;
        }

        $server = Server::find($client->server_id);
        if (! $server) {
            return;
        }

        if (method_exists($this->mikroTikService, 'getActiveSessionDetails')) {
            $session = $this->mikroTikService->getActiveSessionDetails($server, $client->pppoe_username, $actor);
            if ($session === null) {
                return;
            }

            if (! empty($session['online'])) {
                $client->update([
                    'is_online' => true,
                    'online_status' => 'online',
                    'mikrotik_status' => 'active',
                    'mac_address' => $session['caller_id'] ?: $client->mac_address,
                    'ip_address' => $session['address'] ?: $client->ip_address,
                    'session_uptime' => $session['uptime'] ?: null,
                ]);
            } else {
                $client->update([
                    'is_online' => false,
                    'online_status' => 'offline',
                    'mikrotik_status' => 'offline',
                    'mac_address' => $client->mac_locked ? $client->mac_address : null,
                    'session_uptime' => null,
                ]);
            }

            return;
        }

        $activeMac = $this->getActiveCallerIdFromMikroTik($server, $client->pppoe_username, $actor);

        if ($activeMac !== null && $activeMac !== '') {
            $client->update([
                'is_online' => true,
                'online_status' => 'online',
                'mikrotik_status' => 'active',
                'mac_address' => $activeMac,
            ]);
        } else {
            $client->update([
                'is_online' => false,
                'online_status' => 'offline',
                'mikrotik_status' => 'offline',
                'mac_address' => null,
                'session_uptime' => null,
            ]);
        }
    }

    public function syncMikrotikState(Request $request, Client $client): RedirectResponse
    {
        $this->ensureEmployeeAccess($request->user(), $client);

        if (! $client->server_id || empty($client->pppoe_username)) {
            return back()->with('error', 'Client has no assigned MikroTik server or PPPoE username.');
        }

        $server = Server::find($client->server_id);
        if (! $server) {
            return back()->with('error', 'Assigned MikroTik server not found.');
        }

        if (! $this->checkPppoeSecretExistsInMikroTik($server, $client->pppoe_username, $request->user()) && $client->package) {
            $this->pushPppoeSecretToMikroTik($client, $client->package, null, $client->ip_address, $request->user());
        }

        $this->syncLiveConnectionState($client, $request->user());
        $client->refresh();

        if ($request->input('context') === 'mac') {
            $macInfo = $client->mac_address ? "MAC: {$client->mac_address}" : 'Offline (No active MAC)';

            return back()->with('success', "MAC Refresh Successful ({$client->pppoe_username}): {$macInfo}");
        }

        $statusLabel = $client->is_online
            ? 'Active / Online on MikroTik (MAC: '.($client->mac_address ?: 'Connected').')'
            : 'Synced cleanly (Currently Offline on MikroTik)';

        return back()->with('success', "Sync Successful for {$client->pppoe_username} ({$server->name}): {$statusLabel}");
    }

    public function toggleMacLock(Request $request, Client $client): RedirectResponse
    {
        $this->ensureEmployeeAccess($request->user(), $client);

        if ($client->mac_locked) {
            $res = $this->mikroTikService->unbindClientMac($client, $request->user(), false);

            return back()->with($res['success'] ? 'success' : 'error', $res['message']);
        }

        $res = $this->mikroTikService->bindClientMac($client, $request->user());

        return back()->with($res['success'] ? 'success' : 'error', $res['message']);
    }

    public function toggleMikrotikStatus(Request $request, Client $client): JsonResponse|RedirectResponse
    {
        $this->ensureEmployeeAccess($request->user(), $client);

        $enable = $request->has('enable')
            ? $request->boolean('enable')
            : ($client->status !== 'active');

        $client->update([
            'status' => $enable ? 'active' : 'inactive',
            'mikrotik_status' => $enable ? 'active' : 'disabled',
            'is_online' => $enable ? $client->is_online : false,
        ]);

        $mkResult = $this->mikroTikService->toggleClientSecret($client, $enable, $request->user());
        $msg = $mkResult['success']
            ? $mkResult['message']
            : "M.Status turned ".($enable ? 'ON' : 'OFF')." in Client List. ({$mkResult['message']})";

        ActivityLogger::log('client.mikrotik_toggled', $msg, $client);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'enabled' => $enable,
                'status' => $client->status,
                'mikrotik_synced' => $mkResult['success'],
                'message' => $msg,
            ]);
        }

        return back()->with('success', $msg);
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['bind_mac', 'unbind_mac', 'activate', 'deactivate', 'assign_employee', 'change_package'])],
            'client_ids' => ['nullable', 'array'],
            'client_ids.*' => ['integer', 'exists:clients,id'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'package_id' => ['nullable', 'exists:packages,id'],
        ]);

        $query = $this->applyClientVisibilityScope(Client::query(), $request->user())
            ->with('server', 'package')
            ->where('status', '!=', 'left');

        if (! empty($data['client_ids'])) {
            $query->whereIn('id', $data['client_ids']);
        } elseif (! in_array($data['action'], ['bind_mac', 'unbind_mac'], true)) {
            return back()->with('error', 'Please select at least one client first.');
        }

        $targets = $query->get();
        if ($targets->isEmpty()) {
            return back()->with('error', 'No matching clients found for this action.');
        }

        $okCount = 0;
        $failCount = 0;

        foreach ($targets as $c) {
            if ($data['action'] === 'bind_mac') {
                $res = $this->mikroTikService->bindClientMac($c, $request->user());
                $res['success'] ? $okCount++ : $failCount++;
            } elseif ($data['action'] === 'unbind_mac') {
                $res = $this->mikroTikService->unbindClientMac($c, $request->user());
                $res['success'] ? $okCount++ : $failCount++;
            } elseif ($data['action'] === 'activate' || $data['action'] === 'deactivate') {
                $enable = $data['action'] === 'activate';
                $c->update([
                    'status' => $enable ? 'active' : 'inactive',
                    'mikrotik_status' => $enable ? 'active' : 'disabled',
                    'is_online' => $enable ? $c->is_online : false,
                ]);
                $this->mikroTikService->toggleClientSecret($c, $enable, $request->user());
                $okCount++;
            } elseif ($data['action'] === 'assign_employee' && ! empty($data['employee_id'])) {
                $c->update(['assigned_technician_id' => $data['employee_id']]);
                $okCount++;
            } elseif ($data['action'] === 'change_package' && ! empty($data['package_id'])) {
                $pkg = Package::find($data['package_id']);
                if ($pkg) {
                    $c->update(['package_id' => $pkg->id, 'monthly_fee' => $pkg->monthly_price]);
                    $okCount++;
                }
            }
        }

        $label = strtoupper(str_replace('_', ' ', $data['action']));
        $summary = "{$label}: {$okCount} client(s) updated".($failCount > 0 ? " ({$failCount} skipped/offline)." : '.');
        ActivityLogger::log('client.bulk_action', $summary);

        return back()->with($okCount > 0 ? 'success' : 'error', $summary);
    }

    protected function applySearchFilter(Builder $query, string $search): void
    {
        $like = '%'.mb_strtolower(trim($search)).'%';
        $query->where(function ($q) use ($like) {
            $q->whereRaw('LOWER(name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(customer_id) LIKE ?', [$like])
                ->orWhereRaw('LOWER(phone) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(pppoe_username, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(ip_address, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(mac_address, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(email, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(zone, \'\')) LIKE ?', [$like])
                ->orWhereHas('user', fn ($uq) => $uq->whereRaw('LOWER(username) LIKE ?', [$like]));
        });
    }

    public function quickSearch(Request $request): JsonResponse
    {
        $term = $request->string('q')->trim()->toString();
        if ($term === '') {
            return response()->json(['results' => []]);
        }

        $query = $this->applyClientVisibilityScope(Client::query(), $request->user())
            ->with(['package:id,name', 'pop:id,name', 'invoices' => fn ($q) => $q->whereIn('status', ['unpaid', 'partial', 'overdue'])]);

        $this->applySearchFilter($query, $term);

        $clients = $query->orderByRaw('CASE WHEN LOWER(customer_id) = ? OR LOWER(COALESCE(pppoe_username, \'\')) = ? THEN 0 ELSE 1 END', [
            mb_strtolower($term),
            mb_strtolower($term),
        ])
            ->orderBy('name')
            ->limit(15)
            ->get();

        $results = $clients->map(fn (Client $c) => [
            'id' => $c->id,
            'customer_id' => $c->customer_id,
            'name' => $c->name,
            'pppoe_username' => $c->pppoe_username,
            'phone' => $c->phone,
            'package' => $c->package?->name ?? 'N/A',
            'zone' => $c->zone ?: ($c->area ?: '-'),
            'pop' => $c->pop?->name,
            'status' => $c->status,
            'is_online' => (bool) $c->is_online,
            'ip_address' => $c->ip_address,
            'mac_address' => $c->mac_address,
            'due_amount' => round((float) $c->invoices->sum('due_amount'), 2),
            'url' => route('clients.show', $c),
        ])->values();

        return response()->json(['results' => $results]);
    }

    public function index(Request $request): View|StreamedResponse
    {
        $currentUser = $request->user();
        $baseQuery = $this->applyClientVisibilityScope(Client::query(), $currentUser);

        $query = (clone $baseQuery)
            ->with(['user', 'package', 'pop', 'server']);

        $status = $request->string('status')->toString();
        if ($status === 'waiver') {
            $query->where('status', '!=', 'left')->where('is_waiver', true);
        } elseif ($status !== '') {
            $query->where('status', $status);
        } else {
            $query->where('status', '!=', 'left');
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $this->applySearchFilter($query, $search);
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

        if ($connType = $request->string('connection_type')->toString()) {
            $query->where('connection_type', $connType);
        }

        if ($protocol = $request->string('protocol')->toString()) {
            $query->where('protocol', $protocol);
        }

        if ($profile = $request->string('profile')->toString()) {
            $query->whereHas('package', fn ($pq) => $pq->where('name', $profile)->orWhere('mikrotik_profile', $profile));
        }

        if ($subZone = $request->string('sub_zone')->toString()) {
            $query->where('sub_zone', $subZone);
        }

        if ($box = $request->string('box')->toString()) {
            $query->where('box', $box);
        }

        if ($clientType = $request->string('client_type')->toString()) {
            if ($clientType === 'VIP') {
                $query->where('is_waiver', true);
            } else {
                $query->where(fn ($cq) => $cq->where('notes', 'like', "%{$clientType}%")->orWhere('connection_type', 'like', "%{$clientType}%"));
            }
        }

        if ($mStatus = $request->string('m_status')->toString()) {
            if ($mStatus === 'online') {
                $query->where(fn ($mq) => $mq->where('is_online', true)->orWhere('status', 'active'));
            } elseif ($mStatus === 'offline') {
                $query->where('is_online', false)->where('status', '!=', 'active');
            }
        }

        if ($customStatus = $request->string('custom_status')->toString()) {
            if ($customStatus === 'new') {
                $query->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
            } elseif ($customStatus === 'renewed') {
                $query->where('status', 'active')->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()]);
            } elseif ($customStatus === 'due') {
                $query->whereHas('invoices', fn ($iq) => $iq->whereIn('status', ['unpaid', 'partial', 'overdue']));
            }
        }

        if ($fromDate = $request->string('from_date')->toString()) {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate = $request->string('to_date')->toString()) {
            $query->whereDate('created_at', '<=', $toDate);
        }

        if ($techId = $request->string('assigned_technician_id')->toString()) {
            $query->where('assigned_technician_id', $techId);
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

        $sort = $request->string('sort')->toString();
        $dir = strtolower($request->string('dir')->toString()) === 'desc' ? 'desc' : 'asc';
        if ($sort === 'customer_id') {
            $query->orderByRaw("LENGTH(customer_id) {$dir}, customer_id {$dir}");
        } elseif ($sort === 'pppoe_username') {
            $query->orderByRaw("LOWER(COALESCE(pppoe_username, customer_id)) {$dir}");
        } elseif ($sort === 'zone') {
            $query->orderByRaw("LOWER(COALESCE(zone, area, '')) {$dir}");
        } else {
            $query->latest('id');
        }

        $perPage = in_array((int) $request->get('per_page'), [15, 25, 50, 100, 500, 1000], true) ? (int) $request->get('per_page') : 100;
        $clients = $query->paginate($perPage)->withQueryString();
        $isPopUser = $currentUser?->isPopUser() ?? false;
        $activePop = $isPopUser ? $currentUser->activePop() : null;
        $packages = $isPopUser
            ? $this->tariffService->getPackagesForPop($activePop)
            : Package::where('status', 'active')->orderBy('monthly_price')->get();
        $servers = Server::when($isPopUser && $activePop?->server_id, fn ($q) => $q->where('id', $activePop->server_id))->orderBy('name')->get();
        $pops = $isPopUser && $activePop ? collect([$activePop]) : Pop::orderBy('name')->get();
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
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;

        $packages = $isPopUser
            ? $this->tariffService->getPackagesForPop($activePop)
            : Package::where('status', 'active')->orderBy('monthly_price')->get();

        // Expose effective selling price on each package for the customer-facing form dropdown
        if ($isPopUser) {
            $packages->each(function (Package $pkg) {
                $pkg->monthly_price = $pkg->getAttribute('effective_selling_price') ?? $pkg->monthly_price;
            });
        }

        $pops = $isPopUser && $activePop ? collect([$activePop]) : Pop::orderBy('name')->get();
        $zones = $this->getZoneOptions();
        $servers = Server::when($isPopUser && $activePop?->server_id, fn ($q) => $q->where('id', $activePop->server_id))->orderBy('name')->get();
        if ($servers->isEmpty()) {
            $servers = Server::where('is_enabled', true)->orderBy('name')->get();
        }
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

        $distRow = Setting::where('key', 'config_list_district')->first();
        $districts = $distRow && $distRow->value ? (json_decode($distRow->value, true) ?: []) : [
            ['name' => 'Dhaka'], ['name' => 'Gazipur'], ['name' => 'Narayanganj'], ['name' => 'Chattogram'],
        ];
        $upzRow = Setting::where('key', 'config_list_upazila')->first();
        $upazilas = $upzRow && $upzRow->value ? (json_decode($upzRow->value, true) ?: []) : [
            ['name' => 'Mirpur', 'code' => 'Dhaka'], ['name' => 'Uttara', 'code' => 'Dhaka'],
            ['name' => 'Dhanmondi', 'code' => 'Dhaka'], ['name' => 'Mohammadpur', 'code' => 'Dhaka'],
        ];

        return view('clients.create', compact(
            'packages',
            'pops',
            'zones',
            'servers',
            'employees',
            'districts',
            'upazilas',
            'mikrotikProfiles',
            'serverProfilesById',
            'nextCustomerId',
            'prefill'
        ));
    }

    public function show(Request $request, Client $client): View
    {
        $this->ensureEmployeeAccess($request->user(), $client);
        $client->load([
            'user',
            'package',
            'pop',
            'server',
            'assignedTechnician',
            'subscriptions.package',
            'invoices',
            'payments.receiver',
            'tickets.category',
        ]);

        return view('clients.show', compact('client'));
    }

    public function edit(Request $request, Client $client): View
    {
        $this->ensureEmployeeAccess($request->user(), $client);

        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : $client->pop;

        $client->load(['user', 'package', 'pop', 'server']);
        $packages = ($isPopUser || $activePop)
            ? $this->tariffService->getPackagesForPop($activePop)
            : Package::where('status', 'active')->orderBy('monthly_price')->get();
        $pops = $isPopUser && $activePop ? collect([$activePop]) : Pop::orderBy('name')->get();
        $zones = $this->getZoneOptions();
        $servers = Server::orderBy('name')->get();
        $employees = $this->getEmployeeOptions();
        $technicians = $employees;
        $mikrotikProfiles = $this->getServerProfiles($client->server, $request->user());

        return view('clients.edit', compact(
            'client',
            'packages',
            'pops',
            'zones',
            'servers',
            'employees',
            'technicians',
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
            'connection_type' => ['nullable', 'string', 'max:50'],
            'protocol' => ['nullable', 'string', 'max:30'],
            'remote_address' => ['nullable', 'string', 'max:60'],
            'ip_address' => ['nullable', 'ip'],
            'mac_address' => ['nullable', 'string', 'max:30'],
            'pop_id' => ['nullable'],
            'sub_zone' => ['nullable', 'string', 'max:120'],
            'zone' => ['nullable', 'string', 'max:120'],
            'box' => ['nullable', 'string', 'max:80'],
            'olt' => ['nullable', 'string', 'max:80'],
            'package_id' => ['nullable', 'exists:packages,id'],
            'mikrotik_profile' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended', 'pending', 'left'])],
            'pppoe_username' => ['nullable', 'string', 'max:120', 'unique:clients,pppoe_username'],
            'pppoe_password' => ['nullable', 'string', 'max:120'],
            'installation_date' => ['nullable', 'date'],
            'monthly_fee' => ['nullable', 'numeric', 'min:0'],
            'subscription_start_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'is_waiver' => ['nullable', 'boolean'],
            'assigned_technician_id' => ['nullable'],
        ]);

        $syncedToServer = false;
        $syncNote = '';
        $client = null;
        $package = null;

        try {
            DB::beginTransaction();

            $package = ! empty($data['package_id']) ? Package::findOrFail($data['package_id']) : null;
            $customerCode = ! empty($data['customer_id']) ? trim((string) $data['customer_id']) : $this->generateNextCustomerCode();
            $pppoePassword = ! empty($data['pppoe_password']) ? $data['pppoe_password'] : '123456';

            $user = null;
            if (! empty($data['email'])) {
                $user = User::where('email', $data['email'])->first();
            }

            if (! $user) {
                $baseUsername = Str::slug(($data['pppoe_username'] ?? '') ?: ('client-'.$customerCode), '-');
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
                    'email' => ! empty($data['email']) ? $data['email'] : ($username.'@client.local'),
                    'password' => Hash::make($pppoePassword),
                    'status' => $data['status'] === 'active' ? 'active' : 'inactive',
                ]);
            }

            $serverId = null;
            if (! empty($data['server_id']) and is_numeric($data['server_id']) and Server::whereKey((int) $data['server_id'])->exists()) {
                $serverId = (int) $data['server_id'];
            }

            $pop = $request->user()?->isPopUser()
                ? $request->user()->activePop()
                : ((! empty($data['pop_id']) and is_numeric($data['pop_id'])) ? Pop::find((int) $data['pop_id']) : null);
            if (! $pop and ! empty($data['zone']) and ! $request->user()?->isPopUser()) {
                $pop = Pop::where('name', $data['zone'])->first();
            }
            $subZoneLabel = $data['sub_zone'] ?? ((! empty($data['pop_id']) and ! is_numeric($data['pop_id'])) ? $data['pop_id'] : null);
            $zoneName = ! empty($data['zone']) ? $data['zone'] : ($pop?->name ?? 'General');
            $areaName = $data['area'] ?? ($subZoneLabel ?: $zoneName);

            $rawTechId = $data['assigned_technician_id'] ?? null;
            if (empty($rawTechId) and ! $this->isAdminUser($request->user())) {
                $rawTechId = $request->user()?->id;
            }
            $technicianId = $this->resolveValidTechnicianId($rawTechId);

            $rawPhone = isset($data['phone']) ? trim((string) $data['phone']) : '';
            $phoneValue = $rawPhone !== '' ? $rawPhone : '01700000000';
            $tariffTerms = $package ? $this->tariffService->resolvePackageForPop($pop, $package) : null;
            $monthlyFee = array_key_exists('monthly_fee', $data) && $data['monthly_fee'] !== null && $data['monthly_fee'] !== ''
                ? (float) $data['monthly_fee']
                : (float) ($tariffTerms['selling_price'] ?? ($package?->monthly_price ?? 0));
            $buyingCost = (float) ($tariffTerms['buying_price'] ?? $monthlyFee);
            $validityDays = $tariffTerms['validity_days'] ?? ($package?->validity_days ?: 30);

            $connType = $data['connection_type'] ?? 'Optical Fiber';
            $protocolVal = $data['protocol'] ?? (in_array($connType, ['PPPoE', 'Static IP', 'Hotspot'], true) ? $connType : 'PPPoE');
            $pppoeUser = isset($data['pppoe_username']) ? trim((string) $data['pppoe_username']) : null;
            if ($pppoeUser && $pop && $pop->set_prefix_in_username && ! empty($pop->pop_prefix)) {
                $pfx = strtolower(trim((string) $pop->pop_prefix));
                if (! str_starts_with(strtolower($pppoeUser), $pfx)) {
                    $pppoeUser = $pfx.'_'.$pppoeUser;
                }
            }

            $client = Client::create([
                'user_id' => $user->id,
                'customer_id' => $customerCode,
                'name' => $data['name'],
                'phone' => $phoneValue,
                'email' => $data['email'] ?? $user->email,
                'nid_number' => $data['nid_number'] ?? null,
                'area' => $areaName,
                'address' => $data['address'] ?? $areaName,
                'server_id' => $serverId,
                'connection_type' => $connType,
                'protocol' => $protocolVal,
                'pop_id' => $pop?->id,
                'zone' => $zoneName,
                'sub_zone' => $subZoneLabel,
                'box' => $data['box'] ?? null,
                'olt' => $data['olt'] ?? null,
                'package_id' => $package?->id,
                'status' => $data['status'],
                'is_online' => false,
                'online_status' => 'offline',
                'mikrotik_status' => 'offline',
                'pppoe_username' => $pppoeUser,
                'pppoe_password_encrypted' => $pppoePassword,
                'ip_address' => $data['ip_address'] ?? ($data['remote_address'] ?? null),
                'mac_address' => null,
                'installation_date' => $data['installation_date'] ?? now()->toDateString(),
                'subscription_start_date' => $data['subscription_start_date'] ?? now()->toDateString(),
                'monthly_fee' => $monthlyFee,
                'is_waiver' => $request->boolean('is_waiver'),
                'assigned_technician_id' => $technicianId,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($package && in_array($client->status, ['active', 'pending'], true)) {
                $startDate = Carbon::parse($client->subscription_start_date ?? now());
                $sub = Subscription::create([
                    'client_id' => $client->id,
                    'package_id' => $package->id,
                    'start_date' => $startDate->toDateString(),
                    'expiry_date' => $startDate->copy()->addDays($validityDays)->toDateString(),
                    'billing_cycle' => 'monthly',
                    'agreed_price' => $monthlyFee,
                    'status' => $client->status === 'active' ? 'active' : 'suspended',
                    'auto_renew' => true,
                    'created_by' => $request->user()?->id,
                ]);

                if ($pop && $request->user()?->isPopUser() && $pop->pop_type === 'Prepaid' && $pop->fund_start && $client->status === 'active' && $buyingCost > 0) {
                    app(\App\Services\SubscriptionService::class)->deductPrepaidPopWallet(
                        $pop,
                        $package,
                        $client,
                        $buyingCost,
                        'CLI-'.$sub->id,
                        ! empty($tariffTerms['uses_tariff']),
                        $request->user()
                    );
                }
            }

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

        if ($client and $package and $client->server_id and strcasecmp($client->protocol ?? $client->connection_type, 'PPPoE') === 0 and ! empty($client->pppoe_username)) {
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
            'customer_id' => ['nullable', 'string', 'max:50', Rule::unique('clients', 'customer_id')->ignore($client->id)],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'nid_number' => ['nullable', 'string', 'max:50'],
            'area' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'server_id' => ['nullable'],
            'connection_type' => ['nullable', 'string', 'max:50'],
            'remote_address' => ['nullable', 'string', 'max:60'],
            'ip_address' => ['nullable', 'ip'],
            'mac_address' => ['nullable', 'string', 'max:30'],
            'pop_id' => ['nullable'],
            'sub_zone' => ['nullable', 'string', 'max:120'],
            'zone' => ['nullable', 'string', 'max:120'],
            'package_id' => ['nullable', 'exists:packages,id'],
            'mikrotik_profile' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'suspended', 'pending', 'left'])],
            'pppoe_username' => ['nullable', 'string', 'max:120', Rule::unique('clients', 'pppoe_username')->ignore($client->id)],
            'pppoe_password' => ['nullable', 'string', 'max:120'],
            'monthly_fee' => ['nullable', 'numeric', 'min:0'],
            'is_waiver' => ['nullable', 'boolean'],
            'left_reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
            'assigned_technician_id' => ['nullable'],
        ]);

        $serverId = $client->server_id;
        if (array_key_exists('server_id', $data)) {
            $serverId = (! empty($data['server_id']) and is_numeric($data['server_id']) and Server::whereKey((int) $data['server_id'])->exists())
                ? (int) $data['server_id']
                : null;
        }

        $popId = $client->pop_id;
        if (array_key_exists('pop_id', $data)) {
            $popId = (! empty($data['pop_id']) and is_numeric($data['pop_id']) and Pop::whereKey((int) $data['pop_id'])->exists())
                ? (int) $data['pop_id']
                : null;
        }

        $technicianId = array_key_exists('assigned_technician_id', $data)
            ? $this->resolveValidTechnicianId($data['assigned_technician_id'])
            : $client->assigned_technician_id;

        $rawPhone = isset($data['phone']) ? trim((string) $data['phone']) : '';
        $phoneValue = $rawPhone !== '' ? $rawPhone : ($client->phone ?: '01700000000');
        $newStatus = $data['status'] ?? $client->status;

        $updates = [
            'customer_id' => ! empty($data['customer_id']) ? trim((string) $data['customer_id']) : $client->customer_id,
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
            'package_id' => array_key_exists('package_id', $data) ? $data['package_id'] : $client->package_id,
            'status' => $newStatus,
            'pppoe_username' => array_key_exists('pppoe_username', $data) ? $data['pppoe_username'] : $client->pppoe_username,
            'ip_address' => array_key_exists('ip_address', $data) ? $data['ip_address'] : $client->ip_address,
            'mac_address' => array_key_exists('mac_address', $data) ? $data['mac_address'] : $client->mac_address,
            'monthly_fee' => $data['monthly_fee'] ?? $client->monthly_fee,
            'is_waiver' => $request->boolean('is_waiver'),
            'assigned_technician_id' => $technicianId,
            'left_reason' => $data['left_reason'] ?? $client->left_reason,
            'left_at' => $newStatus === 'left' ? ($client->left_at ?? now()->toDateString()) : null,
            'notes' => $data['notes'] ?? $client->notes,
        ];

        if (! empty($data['pppoe_password'])) {
            $updates['pppoe_password_encrypted'] = $data['pppoe_password'];
        }

        $client->update($updates);

        $syncNote = '';
        if ($client->server_id and strcasecmp((string) $client->connection_type, 'PPPoE') === 0 and $client->package and ! empty($client->pppoe_username)) {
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
        $client->update([
            'status' => 'left',
            'left_at' => $client->left_at ?? now()->toDateString(),
            'left_reason' => $request->input('left_reason', $client->left_reason ?: 'Marked as left by staff'),
        ]);

        $client->subscriptions()->where('status', 'active')->update(['status' => 'cancelled']);
        $client->user?->update(['status' => 'inactive']);
        if ($client->server_id && ! empty($client->pppoe_username)) {
            $this->mikroTikService->toggleClientSecret($client, false, $request->user());
        }

        ActivityLogger::log('client.left', "Moved client {$name} (Code #{$client->customer_id}) to Left status", $client);

        return redirect()->route('clients.index')
            ->with('success', "Client {$name} moved to Left Clients.");
    }
}
