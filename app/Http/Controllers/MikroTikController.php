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
        $query = Server::with('pop')->withCount(['clients', 'backups']);
        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('host', 'like', "%{$search}%");
            });
        }
        $servers = $query->orderBy('id')->paginate(15)->withQueryString();
        $pops = Pop::orderBy('name')->get();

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

        $server = Server::create([
            'pop_id' => $data['pop_id'] ?? null,
            'name' => $serverName,
            'host' => $data['host'],
            'api_port' => $data['api_port'],
            'username_encrypted' => $data['username'],
            'password_encrypted' => $data['password'],
            'routeros_version' => $data['routeros_version'],
            'timeout_seconds' => $data['timeout_seconds'],
            'mode' => 'live',
            'is_enabled' => (bool) ($data['is_enabled'] ?? true),
            'connection_status' => 'disconnected',
            'notes' => $data['notes'] ?? null,
        ]);

        // Auto-sync PPPoE secrets immediately upon adding the server
        $syncResult = $this->mikroTikService->syncServer($server, $request->user());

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
            'mode' => 'live',
            'is_enabled' => (bool) ($data['is_enabled'] ?? true),
            'notes' => $data['notes'] ?? null,
        ];

        if (! empty($data['username'])) {
            $payload['username_encrypted'] = $data['username'];
        }
        if (! empty($data['password'])) {
            $payload['password_encrypted'] = $data['password'];
        }

        $server->update($payload);
        $syncResult = $this->mikroTikService->syncServer($server, $request->user());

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
        $servers = Server::where('is_enabled', true)->orderBy('name')->get();
        $selectedServer = $request->integer('server_id')
            ? Server::find($request->integer('server_id'))
            : $servers->first();

        $sessionData = $selectedServer
            ? $this->mikroTikService->fetchActiveConnections($selectedServer, $request->user())
            : ['success' => true, 'mode' => 'live', 'simulated' => false, 'sessions' => [], 'message' => 'No enabled router found.'];

        $pppoeClients = Client::with(['package', 'server'])
            ->where('status', '!=', 'left')
            ->when($selectedServer, fn ($q) => $q->where('server_id', $selectedServer->id))
            ->paginate(15)->withQueryString();

        return view('mikrotik.connections', compact('servers', 'selectedServer', 'sessionData', 'pppoeClients'));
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
        $servers = Server::where('is_enabled', true)->orderBy('name')->get();
        $selectedServer = $request->integer('server_id')
            ? Server::find($request->integer('server_id'))
            : $servers->first();

        $preview = $selectedServer
            ? $this->mikroTikService->getImportPreview($selectedServer)
            : ['secrets' => [], 'mode' => 'live', 'simulated' => false];

        $packages = Package::where('status', 'active')->orderBy('monthly_price')->get();
        $pops = Pop::orderBy('name')->get();

        return view('mikrotik.import', compact('servers', 'selectedServer', 'preview', 'packages', 'pops'));
    }

    public function executeImport(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'server_id' => ['required', 'exists:servers,id'],
            'package_id' => ['nullable', 'exists:packages,id'],
            'pop_id' => ['nullable', 'exists:pops,id'],
            'selected' => ['required', 'array', 'min:1'],
            'selected.*' => ['string', 'max:80'],
        ]);

        $server = Server::findOrFail($data['server_id']);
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

        $imported = 0;
        $skipped = 0;

        foreach ($data['selected'] as $pppoeUser) {
            if (Client::where('pppoe_username', $pppoeUser)->exists()) {
                $skipped++;

                continue;
            }

            $meta = $secretMap->get($pppoeUser, []);
            $matchedPkg = ! empty($meta['profile'])
                ? Package::where('name', 'like', '%'.$meta['profile'].'%')->first()
                : null;

            $this->clientService->createClient([
                'name' => ucwords(str_replace(['_', '.', '-'], ' ', $pppoeUser)),
                'phone' => '01700-'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT),
                'address' => ($server->pop?->area ?? 'Dhaka').' Imported Zone',
                'area' => $server->pop?->area ?? 'Dhaka',
                'pop_id' => $data['pop_id'] ?? $server->pop_id,
                'package_id' => $matchedPkg?->id ?? $defaultPackage->id,
                'server_id' => $server->id,
                'connection_type' => 'PPPoE',
                'pppoe_username' => $pppoeUser,
                'pppoe_password' => $meta['password'] ?? '123456',
                'mac_address' => ($meta['caller_id'] ?? 'N/A') !== 'N/A' ? $meta['caller_id'] : null,
                'status' => ! empty($meta['disabled']) ? 'inactive' : 'active',
            ], $request->user());
            $imported++;
        }

        RouterOperationLog::create([
            'server_id' => $server->id,
            'requested_by' => $request->user()?->id,
            'operation' => 'import_clients',
            'mode' => 'live',
            'result' => 'success',
            'message' => "Exported {$imported} client(s) from {$server->name} to Client List ({$skipped} skipped).",
        ]);

        return redirect()->route('clients.index')->with('success', "Exported {$imported} client(s) to Client List ({$skipped} already existed).");
    }

    public function bulkImportForm(): View
    {
        $packages = Package::where('status', 'active')->orderBy('monthly_price')->get();
        $pops = Pop::orderBy('name')->get();
        $servers = Server::orderBy('name')->get();

        return view('mikrotik.bulk-import', compact('packages', 'pops', 'servers'));
    }

    public function executeBulkImport(Request $request): RedirectResponse
    {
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
                'pop_id' => $data['pop_id'] ?? null,
                'package_id' => $data['package_id'],
                'server_id' => $data['server_id'] ?? null,
                'connection_type' => 'PPPoE',
                'pppoe_username' => $pppoe ?: null,
                'status' => 'active',
            ], $request->user());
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
