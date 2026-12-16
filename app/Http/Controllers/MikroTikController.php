<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Package;
use App\Models\Pop;
use App\Models\RouterOperationLog;
use App\Models\Server;
use App\Models\ServerBackup;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\ClientService;
use App\Services\MikroTikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MikroTikController extends Controller
{
    public function __construct(
        protected MikroTikService $mikroTikService,
        protected ClientService $clientService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;

        $query = Server::with('pop')->withCount(['clients', 'backups']);
        if ($isPopUser) {
            $clientServerIds = $user->scopeClientsForUser(Client::query())
                ->whereNotNull('server_id')
                ->distinct()
                ->pluck('server_id');
            $query->where(function ($q) use ($activePop, $clientServerIds) {
                $q->where('pop_id', $activePop?->id ?? 0);
                if ($activePop?->server_id) {
                    $q->orWhere('id', $activePop->server_id);
                }
                if ($clientServerIds->isNotEmpty()) {
                    $q->orWhereIn('id', $clientServerIds);
                }
            });
        }
        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('host', 'like', "%{$search}%");
            });
        }
        $servers = $query->orderBy('id')->paginate(15)->withQueryString();
        $pops = $isPopUser && $activePop ? collect([$activePop]) : Pop::orderBy('name')->get();

        return view('mikrotik.index', compact('servers', 'pops'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pop_id' => ['nullable', 'exists:pops,id'],
            'name' => ['nullable', 'string', 'max:120'],
            'host' => ['required', 'string', 'max:120'],
            'api_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:150'],
            'routeros_version' => ['required', 'string', 'max:80'],
            'timeout_seconds' => ['required', 'integer', 'min:1', 'max:60'],
            'mode' => ['nullable', Rule::in(['demo', 'live'])],
            'is_enabled' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $serverName = ! empty($data['name'])
            ? $data['name']
            : 'MikroTik-'.(Server::count() + 1).' ('.$data['host'].')';

        $mode = $data['mode'] ?? config('services.mikrotik.mode', 'live');
        $server = Server::create([
            'pop_id' => $data['pop_id'] ?? null,
            'name' => $serverName,
            'host' => $data['host'],
            'api_port' => $data['api_port'],
            'username_encrypted' => $data['username'],
            'password_encrypted' => $data['password'],
            'routeros_version' => $data['routeros_version'],
            'timeout_seconds' => $data['timeout_seconds'],
            'mode' => $mode,
            'is_enabled' => (bool) ($data['is_enabled'] ?? true),
            'connection_status' => $mode === 'demo' ? 'demo' : 'disconnected',
            'notes' => $data['notes'] ?? null,
        ]);

        // Auto-sync PPPoE secrets immediately upon adding the server when enabled
        $syncResult = $server->is_enabled
            ? $this->mikroTikService->syncServer($server, $request->user())
            : ['success' => true, 'message' => 'Server saved in disabled state.'];

        return redirect()->route('mikrotik.index')->with(
            $syncResult['success'] ? 'success' : 'error',
            "Server {$server->name} added. ".$syncResult['message']
        );
    }

    public function edit(Server $server): View
    {
        $pops = Pop::orderBy('name')->get();

        return view('mikrotik.edit', compact('server', 'pops'));
    }

    public function update(Request $request, Server $server): RedirectResponse
    {
        $data = $request->validate([
            'pop_id' => ['nullable', 'exists:pops,id'],
            'name' => ['required', 'string', 'max:120'],
            'host' => ['required', 'string', 'max:120'],
            'api_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'username' => ['nullable', 'string', 'max:100'],
            'password' => ['nullable', 'string', 'max:150'],
            'routeros_version' => ['required', 'string', 'max:80'],
            'timeout_seconds' => ['required', 'integer', 'min:1', 'max:60'],
            'mode' => ['nullable', Rule::in(['demo', 'live'])],
            'is_enabled' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payload = [
            'pop_id' => $data['pop_id'] ?? null,
            'name' => $data['name'],
            'host' => $data['host'],
            'api_port' => $data['api_port'],
            'routeros_version' => $data['routeros_version'],
            'timeout_seconds' => $data['timeout_seconds'],
            'mode' => $data['mode'] ?? $server->mode ?? 'demo',
            'is_enabled' => $request->boolean('is_enabled'),
            'notes' => $data['notes'] ?? null,
        ];

        if (! empty($data['username'])) {
            $payload['username_encrypted'] = $data['username'];
        }
        if (! empty($data['password'])) {
            $payload['password_encrypted'] = $data['password'];
        }

        $server->update($payload);
        $syncResult = $server->is_enabled
            ? $this->mikroTikService->syncServer($server, $request->user())
            : ['success' => true, 'message' => 'Server saved in disabled state.'];

        return redirect()->route('mikrotik.index')->with(
            $syncResult['success'] ? 'success' : 'error',
            "Server {$server->name} updated. ".$syncResult['message']
        );
    }

    public function destroy(Server $server): RedirectResponse
    {
        if ($server->clients()->exists()) {
            return back()->with('error', 'Reassign connected clients before deleting this MikroTik server.');
        }

        $name = $server->name;
        $server->delete();
        ActivityLogger::log('mikrotik.server_deleted', "Deleted MikroTik server {$name}");

        return redirect()->route('mikrotik.index')->with('success', "Server {$name} deleted.");
    }

    public function toggle(Server $server): RedirectResponse
    {
        $server->update(['is_enabled' => ! $server->is_enabled]);
        $state = $server->is_enabled ? 'enabled' : 'disabled';
        ActivityLogger::log('mikrotik.server_toggled', "Server {$server->name} {$state}", $server);

        return back()->with('success', "Server {$server->name} {$state}.");
    }

    public function testConnection(Request $request, Server $server): RedirectResponse
    {
        $result = $this->mikroTikService->testConnection($server, $request->user());

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function sync(Request $request, Server $server): RedirectResponse
    {
        $result = $this->mikroTikService->syncServer($server, $request->user());

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function activeConnections(Request $request): View
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;

        $servers = Server::where('is_enabled', true)
            ->when($isPopUser, function ($q) use ($activePop, $user) {
                $clientServerIds = $user->scopeClientsForUser(Client::query())
                    ->whereNotNull('server_id')
                    ->distinct()
                    ->pluck('server_id');
                $q->where(function ($sq) use ($activePop, $clientServerIds) {
                    $sq->where('pop_id', $activePop?->id ?? 0);
                    if ($activePop?->server_id) {
                        $sq->orWhere('id', $activePop->server_id);
                    }
                    if ($clientServerIds->isNotEmpty()) {
                        $sq->orWhereIn('id', $clientServerIds);
                    }
                });
            })
            ->orderBy('name')
            ->get();

        $serverParam = $request->string('server_id')->toString();
        $selectedServer = ($serverParam !== '' && $serverParam !== 'all' && is_numeric($serverParam))
            ? $servers->firstWhere('id', (int) $serverParam)
            : null;

        $targetServers = $selectedServer ? collect([$selectedServer]) : $servers;
        $allSessions = [];
        $hasSimulated = false;
        $routerErrors = [];
        $syncedSecretsByServer = [];

        foreach ($targetServers as $srv) {
            $res = $this->mikroTikService->fetchActiveConnections($srv, $user);
            if (! empty($res['simulated'])) {
                $hasSimulated = true;
            }
            if (empty($res['success']) && ! empty($res['message'])) {
                $routerErrors[] = $res['message'];
            }
            foreach ($res['sessions'] ?? [] as $s) {
                $s['server_name'] = $srv->name;
                $s['server_id'] = $srv->id;
                $allSessions[] = $s;
            }

            $cached = Setting::where('key', "mikrotik_synced_secrets_{$srv->id}")->first();
            $secretList = $cached && $cached->value ? (json_decode($cached->value, true) ?: []) : [];
            $syncedSecretsByServer[$srv->id] = collect($secretList)
                ->filter(fn ($item) => ! empty($item['username']))
                ->keyBy(fn ($item) => strtolower(trim((string) $item['username'])));
        }

        $scopedBase = Client::with(['package', 'server', 'pop'])
            ->where('status', '!=', 'left')
            ->when($isPopUser, fn ($q) => $user->scopeClientsForUser($q));

        // Dynamic dropdown filter options
        $allScopedClients = (clone $scopedBase)->get();
        $filterOptions = [
            'protocols' => $allScopedClients->pluck('protocol')->filter()->merge(['PPPoE', 'Hotspot', 'Static IP'])->unique()->sort()->values(),
            'zones' => $allScopedClients->pluck('zone')->merge($allScopedClients->pluck('area'))->filter()->unique()->sort()->values(),
            'sub_zones' => $allScopedClients->pluck('sub_zone')->filter()->unique()->sort()->values(),
            'boxes' => $allScopedClients->pluck('box')->filter()->unique()->sort()->values(),
            'connection_types' => $allScopedClients->pluck('connection_type')->filter()->merge(['Optical Fiber', 'UTP Cable', 'Wireless'])->unique()->sort()->values(),
            'olts' => $allScopedClients->pluck('olt')->filter()->unique()->sort()->values(),
        ];

        $statsQuery = (clone $scopedBase)->when($selectedServer, fn ($q) => $q->where('server_id', $selectedServer->id));
        $monitorStats = [
            'total_users' => (clone $statsQuery)->count(),
            'online_users' => (clone $statsQuery)->where('is_online', true)->count(),
            'offline_users' => (clone $statsQuery)->where('is_online', false)->count(),
        ];

        // Apply selected dropdown filters
        $filteredQuery = (clone $scopedBase);
        if ($selectedServer) {
            $filteredQuery->where('server_id', $selectedServer->id);
        }
        $serviceFilter = $request->string('service')->trim()->toString() ?: $request->string('protocol')->trim()->toString();
        if ($serviceFilter !== '') {
            $filteredQuery->whereRaw('LOWER(protocol) = ?', [strtolower($serviceFilter)]);
        }
        $monitorStatus = strtolower($request->string('monitor_status')->trim()->toString());
        if ($monitorStatus === 'connected' || $monitorStatus === 'online') {
            $filteredQuery->where('is_online', true);
        } elseif ($monitorStatus === 'disconnected' || $monitorStatus === 'offline') {
            $filteredQuery->where('is_online', false);
        }
        if ($zone = $request->string('zone')->trim()->toString()) {
            $filteredQuery->where(function ($q) use ($zone) {
                $q->where('zone', $zone)->orWhere('area', $zone);
            });
        }
        if ($subZone = $request->string('sub_zone')->trim()->toString()) {
            $filteredQuery->where('sub_zone', $subZone);
        }
        if ($box = $request->string('box')->trim()->toString()) {
            $filteredQuery->where('box', $box);
        }
        if ($connType = $request->string('connection_type')->trim()->toString()) {
            $filteredQuery->whereRaw('LOWER(connection_type) = ?', [strtolower($connType)]);
        }
        if ($olt = $request->string('olt')->trim()->toString()) {
            $filteredQuery->where('olt', $olt);
        }
        if ($search = $request->string('search')->trim()->toString()) {
            $filteredQuery->where(function ($q) use ($search) {
                $q->where('customer_id', 'like', "%{$search}%")
                    ->orWhere('pppoe_username', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('mac_address', 'like', "%{$search}%");
            });
        }

        $activeView = $request->string('view')->toString() ?: 'online';
        $tariffService = app(\App\Services\TariffService::class);
        $matchedCollection = $filteredQuery->orderByDesc('is_online')->orderBy('customer_id')->get()->map(function (Client $c) use ($syncedSecretsByServer, $tariffService) {
            $uname = strtolower(trim((string) $c->pppoe_username));
            $secret = ($c->server_id && isset($syncedSecretsByServer[$c->server_id]))
                ? $syncedSecretsByServer[$c->server_id]->get($uname)
                : null;
            $expectedProfile = $c->package
                ? ($c->pop ? $tariffService->resolvePackageForPop($c->pop, $c->package)['mikrotik_profile'] : ($c->package->mikrotik_profile ?: $c->package->name))
                : 'default';

            $c->setAttribute('mikrotik_secret', $secret);
            $c->setAttribute('expected_profile', $expectedProfile);

            return $c;
        });

        if ($activeView === 'disabled_system_enabled_mikrotik') {
            $matchedCollection = $matchedCollection->filter(function (Client $c) {
                $secret = $c->getAttribute('mikrotik_secret');

                return $c->status !== 'active' && is_array($secret) && empty($secret['disabled']);
            })->values();
        } elseif ($activeView === 'enabled_system_disabled_mikrotik') {
            $matchedCollection = $matchedCollection->filter(function (Client $c) {
                $secret = $c->getAttribute('mikrotik_secret');

                return $c->status === 'active' && is_array($secret) && ! empty($secret['disabled']);
            })->values();
        } elseif ($activeView === 'profile_mismatch') {
            $matchedCollection = $matchedCollection->filter(function (Client $c) {
                $secret = $c->getAttribute('mikrotik_secret');
                $routerProf = strtolower(trim((string) ($secret['profile'] ?? '')));
                $expectedProf = strtolower(trim((string) $c->getAttribute('expected_profile')));

                return is_array($secret) && $routerProf !== '' && $routerProf !== $expectedProf;
            })->values();
        }

        $perPage = in_array((int) $request->get('per_page'), [10, 25, 50, 100], true) ? (int) $request->get('per_page') : 100;
        $currentPage = \Illuminate\Pagination\Paginator::resolveCurrentPage();
        $pagedItems = $matchedCollection->forPage($currentPage, $perPage)->values();
        $pppoeClients = new \Illuminate\Pagination\LengthAwarePaginator(
            $pagedItems,
            $matchedCollection->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $sessionData = [
            'success' => empty($routerErrors) || ! empty($allSessions),
            'mode' => $hasSimulated ? 'demo' : 'live',
            'simulated' => $hasSimulated,
            'sessions' => $allSessions,
            'errors' => $routerErrors,
            'message' => $selectedServer
                ? "Live sessions on {$selectedServer->name} ({$monitorStats['online_users']} online)."
                : 'Monitoring '.max(1, $targetServers->count())." live router(s) ({$monitorStats['online_users']} online).",
        ];

        return view('mikrotik.connections', compact(
            'servers',
            'selectedServer',
            'sessionData',
            'pppoeClients',
            'monitorStats',
            'filterOptions',
            'activeView',
            'perPage'
        ));
    }

    public function syncAllMonitoring(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;

        $servers = Server::where('is_enabled', true)
            ->when($isPopUser, function ($q) use ($activePop) {
                $q->where(function ($sq) use ($activePop) {
                    $sq->where('pop_id', $activePop?->id ?? 0);
                    if ($activePop?->server_id) {
                        $sq->orWhere('id', $activePop->server_id);
                    }
                });
            })
            ->get();

        $okCount = 0;
        $errors = [];
        foreach ($servers as $srv) {
            $res = $this->mikroTikService->syncServer($srv, $user);
            if (! empty($res['success'])) {
                $okCount++;
            } elseif (! empty($res['message'])) {
                $errors[] = $srv->name.': '.$res['message'];
            }
        }

        if ($okCount > 0 && empty($errors)) {
            return redirect()->route('mikrotik.connections')->with('success', "Synced clients & live sessions across {$okCount} MikroTik server(s).");
        }
        if ($okCount > 0) {
            return redirect()->route('mikrotik.connections')->with('success', "Synced {$okCount} server(s). Some routers failed: ".implode(' | ', $errors));
        }

        return redirect()->route('mikrotik.connections')->with('error', ! empty($errors) ? implode(' | ', $errors) : 'No enabled MikroTik servers to sync.');
    }

    public function backups(Request $request): View
    {
        $servers = Server::orderBy('name')->get();
        $backups = ServerBackup::with(['server', 'creator'])->latest()->paginate(15);

        return view('mikrotik.backups', compact('servers', 'backups'));
    }

    public function createBackup(Request $request, Server $server): RedirectResponse
    {
        $backup = $this->mikroTikService->createBackup($server, $request->user());

        return back()->with(
            $backup->status === 'completed' ? 'success' : 'error',
            "{$backup->backup_name}: {$backup->notes}"
        );
    }

    public function importForm(Request $request): View
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;

        $servers = Server::where('is_enabled', true)
            ->when($isPopUser, function ($q) use ($activePop, $user) {
                $clientServerIds = $user->scopeClientsForUser(Client::query())
                    ->whereNotNull('server_id')
                    ->distinct()
                    ->pluck('server_id');
                $q->where(function ($sq) use ($activePop, $clientServerIds) {
                    $sq->where('pop_id', $activePop?->id ?? 0);
                    if ($activePop?->server_id) {
                        $sq->orWhere('id', $activePop->server_id);
                    }
                    if ($clientServerIds->isNotEmpty()) {
                        $sq->orWhereIn('id', $clientServerIds);
                    }
                });
            })
            ->orderBy('name')
            ->get();

        if ($servers->isEmpty() && $isPopUser) {
            $servers = Server::where('is_enabled', true)->orderBy('name')->get();
        }

        $selectedServer = $request->integer('server_id')
            ? $servers->firstWhere('id', $request->integer('server_id')) ?? $servers->first()
            : $servers->first();

        $preview = $selectedServer
            ? $this->mikroTikService->getImportPreview($selectedServer)
            : ['secrets' => [], 'mode' => 'live', 'simulated' => false];

        $importedPppoeSet = Client::whereNotNull('pppoe_username')
            ->pluck('pppoe_username')
            ->map(fn ($u) => strtolower(trim((string) $u)))
            ->filter()
            ->flip()
            ->all();

        $userType = $request->string('user_type')->toString() ?: 'Unique';
        $profileFilter = $request->string('profile')->trim()->toString();
        $protocolFilter = strtolower($request->string('protocol')->trim()->toString());

        $preview['secrets'] = collect($preview['secrets'] ?? [])
            ->map(function ($sec) use ($importedPppoeSet) {
                $arr = is_array($sec) ? $sec : ['username' => (string) $sec];
                $uname = strtolower(trim((string) ($arr['username'] ?? ($arr['name'] ?? ''))));
                $arr['is_imported'] = $uname !== '' && isset($importedPppoeSet[$uname]);

                return $arr;
            })
            ->filter(function ($arr) use ($userType, $profileFilter, $protocolFilter) {
                if ($userType === 'Unique' && ! empty($arr['is_imported'])) {
                    return false;
                }
                if ($userType === 'Imported' && empty($arr['is_imported'])) {
                    return false;
                }
                if ($profileFilter !== '' && strcasecmp((string) ($arr['profile'] ?? ''), $profileFilter) !== 0) {
                    return false;
                }
                if ($protocolFilter !== '' && $protocolFilter !== 'all' && strcasecmp((string) ($arr['service'] ?? 'pppoe'), $protocolFilter) !== 0) {
                    return false;
                }

                return true;
            })
            ->values()
            ->all();

        $packages = $isPopUser
            ? app(\App\Services\TariffService::class)->getPackagesForPop($activePop)
            : Package::where('status', 'active')->orderBy('monthly_price')->get();
        $pops = $isPopUser && $activePop ? collect([$activePop]) : Pop::orderBy('name')->get();

        return view('mikrotik.import', compact('servers', 'selectedServer', 'preview', 'packages', 'pops', 'activePop', 'userType'));
    }

    public function executeImport(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;

        $data = $request->validate([
            'server_id' => ['required', 'exists:servers,id'],
            'package_id' => ['nullable', 'exists:packages,id'],
            'pop_id' => ['nullable', 'exists:pops,id'],
            'selected' => ['required', 'array', 'min:1'],
            'selected.*' => ['string', 'max:80'],
        ]);

        $server = Server::findOrFail($data['server_id']);
        $targetPopId = $isPopUser ? $activePop?->id : ($data['pop_id'] ?? $server->pop_id);
        $targetPop = $targetPopId ? Pop::find($targetPopId) : null;

        $defaultPackage = ! empty($data['package_id'])
            ? Package::find($data['package_id'])
            : Package::orderBy('monthly_price')->first();

        if (! $defaultPackage) {
            $defaultPackage = Package::create([
                'code' => 'PKG-DEFAULT',
                'name' => 'Default Broadband',
                'download_speed_mbps' => 10,
                'upload_speed_mbps' => 10,
                'monthly_price' => 500,
                'validity_days' => 30,
                'status' => 'active',
            ]);
        }

        // Load synced secrets map so we preserve real router passwords & profiles
        $cached = Setting::where('key', "mikrotik_synced_secrets_{$server->id}")->first();
        $secretMap = collect($cached && $cached->value ? (json_decode($cached->value, true) ?: []) : [])
            ->keyBy('username');

        $tariffService = app(\App\Services\TariffService::class);
        $popTariffPackages = $targetPop ? $tariffService->getPackagesForPop($targetPop) : collect();

        $imported = 0;
        $skipped = 0;

        foreach ($data['selected'] as $pppoeUser) {
            if (Client::where('pppoe_username', $pppoeUser)->exists()) {
                $skipped++;

                continue;
            }

            $meta = $secretMap->get($pppoeUser, []);
            $profName = trim((string) ($meta['profile'] ?? ''));
            $matchedPkg = null;
            if ($profName !== '') {
                $matchedPkg = $popTariffPackages->first(fn ($p) => strcasecmp((string) ($p->effective_mikrotik_profile ?? ''), $profName) === 0)
                    ?? Package::where('mikrotik_profile', $profName)->first()
                    ?? Package::where('name', 'like', '%'.$profName.'%')->first();
            }

            $this->clientService->createClient([
                'name' => ucwords(str_replace(['_', '.', '-'], ' ', $pppoeUser)),
                'phone' => '01700-'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT),
                'address' => ($targetPop?->area ?? $server->pop?->area ?? 'Dhaka').' Imported Zone',
                'area' => $targetPop?->area ?? $server->pop?->area ?? 'Dhaka',
                'zone' => $targetPop?->area ?? $server->pop?->area ?? 'Dhaka',
                'pop_id' => $targetPopId,
                'package_id' => $matchedPkg?->id ?? $defaultPackage->id,
                'server_id' => $server->id,
                'connection_type' => 'Optical Fiber',
                'protocol' => 'PPPoE',
                'pppoe_username' => $pppoeUser,
                'pppoe_password' => $meta['password'] ?? '123456',
                'mac_address' => null,
                'status' => ! empty($meta['disabled']) ? 'inactive' : 'active',
            ], $user);
            $imported++;
        }

        RouterOperationLog::create([
            'server_id' => $server->id,
            'requested_by' => $user?->id,
            'operation' => 'import_clients',
            'mode' => $server->mode ?: 'live',
            'result' => 'success',
            'message' => "Exported {$imported} client(s) from {$server->name} to Client List ({$skipped} skipped).",
        ]);

        return redirect()->route('clients.index')->with('success', "Exported {$imported} client(s) to Client List ({$skipped} already existed).");
    }

    public function bulkImportForm(Request $request): View
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;

        $packages = $isPopUser
            ? app(\App\Services\TariffService::class)->getPackagesForPop($activePop)
            : Package::where('status', 'active')->orderBy('monthly_price')->get();
        $pops = $isPopUser && $activePop ? collect([$activePop]) : Pop::orderBy('name')->get();
        $servers = Server::when($isPopUser && $activePop?->server_id, fn ($q) => $q->where('id', $activePop->server_id))->orderBy('name')->get();
        if ($servers->isEmpty() && $isPopUser) {
            $servers = Server::orderBy('name')->get();
        }

        return view('mikrotik.bulk-import', compact('packages', 'pops', 'servers'));
    }

    public function executeBulkImport(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;

        $data = $request->validate([
            'package_id' => ['required', 'exists:packages,id'],
            'pop_id' => ['nullable', 'exists:pops,id'],
            'server_id' => ['nullable', 'exists:servers,id'],
            'csv_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
            'csv_rows' => ['required_without:csv_file', 'nullable', 'string'],
        ]);

        $rawCsv = $request->hasFile('csv_file')
            ? (string) file_get_contents($request->file('csv_file')->getRealPath())
            : (string) ($data['csv_rows'] ?? '');

        $lines = preg_split('/\r\n|\r|\n/', trim($rawCsv));
        $created = 0;
        $skipped = 0;
        $targetPopId = $isPopUser ? $activePop?->id : ($data['pop_id'] ?? null);

        foreach ($lines as $idx => $line) {
            $line = trim($line);
            if ($line === '' or ($idx === 0 and str_starts_with(strtolower($line), 'name,'))) {
                continue;
            }
            $cols = str_getcsv($line);
            if (count($cols) < 4) {
                $skipped++;

                continue;
            }
            [$name, $phone, $area, $pppoe] = array_map('trim', array_slice($cols, 0, 4));
            $address = trim($cols[4] ?? ($area.', Dhaka'));

            if (! $name or ! $phone or ($pppoe and Client::where('pppoe_username', $pppoe)->exists())) {
                $skipped++;

                continue;
            }

            $this->clientService->createClient([
                'name' => $name,
                'phone' => $phone,
                'area' => $area ?: 'Dhaka',
                'address' => $address,
                'pop_id' => $targetPopId,
                'package_id' => $data['package_id'],
                'server_id' => $data['server_id'] ?? $activePop?->server_id,
                'connection_type' => 'Optical Fiber',
                'protocol' => 'PPPoE',
                'pppoe_username' => $pppoe ?: null,
                'status' => 'active',
            ], $user);
            $created++;
        }

        return redirect()->route('clients.index')
            ->with('success', "Bulk import finished: {$created} client(s) created, {$skipped} skipped.");
    }

    public function logs(): View
    {
        $logs = RouterOperationLog::with(['server', 'requester'])->latest()->paginate(20);

        return view('mikrotik.logs', compact('logs'));
    }
}
