<?php

namespace App\Services;

use App\Models\Client;
use App\Models\RouterOperationLog;
use App\Models\Server;
use App\Models\ServerBackup;
use App\Models\User;
use RouterOS\Client as RouterOsClient;
use RouterOS\Config as RouterOsConfig;
use RouterOS\Query as RouterOsQuery;
use Throwable;

class MikroTikService
{
    public function testConnection(Server $server, ?User $actor = null): array
    {
        if (! $server->is_enabled) {
            return $this->logResult($server, 'test_connection', 'failed', 'Server is disabled in configuration.', [], $actor);
        }

        if ($server->mode === 'demo') {
            $server->update([
                'connection_status' => 'demo',
                'last_synced_at' => now(),
                'last_error' => null,
            ]);

            return $this->logResult(
                $server,
                'test_connection',
                'success',
                'Simulated Demo Mode handshake succeeded (not a live RouterOS socket connection).',
                [
                    'simulated' => true,
                    'identity' => $server->name,
                    'version' => $server->routeros_version,
                    'uptime' => '18d 07:42:11 (simulated)',
                    'cpu_load' => '14% (simulated)',
                ],
                $actor
            );
        }

        try {
            $client = $this->connectLive($server);
            $resources = $client->query(new RouterOsQuery('/system/resource/print'))->read();
            $server->update([
                'connection_status' => 'connected',
                'last_synced_at' => now(),
                'last_error' => null,
                'routeros_version' => $resources[0]['version'] ?? $server->routeros_version,
            ]);

            return $this->logResult(
                $server,
                'test_connection',
                'success',
                'Live MikroTik RouterOS API connection verified.',
                ['simulated' => false, 'resources' => $resources[0] ?? []],
                $actor
            );
        } catch (Throwable $e) {
            $server->update([
                'connection_status' => 'error',
                'last_error' => $e->getMessage(),
            ]);

            return $this->logResult(
                $server,
                'test_connection',
                'failed',
                'Live RouterOS connection failed: '.$e->getMessage(),
                ['simulated' => false],
                $actor
            );
        }
    }

    public function fetchActiveConnections(Server $server, ?User $actor = null): array
    {
        if ($server->mode === 'demo') {
            $clients = $server->clients()->with('package')->where('status', 'active')->take(12)->get();
            $sessions = $clients->map(function (Client $c, int $idx) {
                $rxMbps = round(max(1.2, ($c->package?->download_speed_mbps ?? 20) * (0.25 + ($idx % 5) * 0.12)), 1);
                $txMbps = round(max(0.5, ($c->package?->upload_speed_mbps ?? 20) * (0.15 + ($idx % 4) * 0.1)), 1);

                return [
                    'name' => $c->pppoe_username ?: strtolower($c->customer_id),
                    'client_name' => $c->name,
                    'customer_id' => $c->customer_id,
                    'service' => 'pppoe',
                    'address' => $c->ip_address ?: '10.10.'.($serverIpOctet = ($idx + 2)).'.'.(10 + $idx),
                    'caller_id' => $c->mac_address ?: sprintf('AA:BB:CC:10:%02X:%02X', $idx + 1, ($idx * 7) % 255),
                    'uptime' => sprintf('%dd %02d:%02d:15', ($idx % 5) + 1, ($idx * 3) % 24, ($idx * 11) % 60),
                    'rx_mbps' => $rxMbps,
                    'tx_mbps' => $txMbps,
                    'profile' => $c->package?->mikrotik_profile ?: ($c->package?->name ?? 'Default'),
                    'simulated' => true,
                ];
            })->all();

            $this->logResult($server, 'fetch_active_sessions', 'success', 'Loaded '.count($sessions).' simulated active PPPoE sessions (Demo Mode).', ['count' => count($sessions)], $actor);

            return [
                'success' => true,
                'mode' => 'demo',
                'simulated' => true,
                'sessions' => $sessions,
                'message' => 'Demo Mode: Displaying simulated active PPPoE sessions based on assigned clients.',
            ];
        }

        try {
            $client = $this->connectLive($server);
            $active = $client->query(new RouterOsQuery('/ppp/active/print'))->read();
            $sessions = collect($active)->map(fn ($row) => [
                'name' => $row['name'] ?? '-',
                'client_name' => '-',
                'customer_id' => '-',
                'service' => $row['service'] ?? 'pppoe',
                'address' => $row['address'] ?? '-',
                'caller_id' => $row['caller-id'] ?? '-',
                'uptime' => $row['uptime'] ?? '-',
                'rx_mbps' => null,
                'tx_mbps' => null,
                'profile' => '-',
                'simulated' => false,
            ])->all();

            $server->update(['connection_status' => 'connected', 'last_synced_at' => now(), 'last_error' => null]);
            $this->logResult($server, 'fetch_active_sessions', 'success', 'Fetched '.count($sessions).' live active PPPoE sessions.', ['count' => count($sessions)], $actor);

            return [
                'success' => true,
                'mode' => 'live',
                'simulated' => false,
                'sessions' => $sessions,
                'message' => 'Live RouterOS active sessions loaded.',
            ];
        } catch (Throwable $e) {
            $server->update(['connection_status' => 'error', 'last_error' => $e->getMessage()]);
            $this->logResult($server, 'fetch_active_sessions', 'failed', $e->getMessage(), [], $actor);

            return [
                'success' => false,
                'mode' => 'live',
                'simulated' => false,
                'sessions' => [],
                'message' => 'Failed to fetch live sessions: '.$e->getMessage(),
            ];
        }
    }

    public function syncServer(Server $server, ?User $actor = null): array
    {
        if ($server->mode === 'demo') {
            $count = $server->clients()->count();
            $server->update(['connection_status' => 'demo', 'last_synced_at' => now(), 'last_error' => null]);

            return $this->logResult(
                $server,
                'sync_clients',
                'success',
                "Demo Mode synchronization completed for {$count} assigned PPPoE client profile(s).",
                ['synced_clients' => $count, 'simulated' => true],
                $actor
            );
        }

        try {
            $client = $this->connectLive($server);
            $secrets = $client->query(new RouterOsQuery('/ppp/secret/print'))->read();
            $server->update(['connection_status' => 'connected', 'last_synced_at' => now(), 'last_error' => null]);

            return $this->logResult(
                $server,
                'sync_clients',
                'success',
                'Synchronized '.count($secrets).' PPPoE secrets from live RouterOS.',
                ['secrets_count' => count($secrets), 'simulated' => false],
                $actor
            );
        } catch (Throwable $e) {
            $server->update(['connection_status' => 'error', 'last_error' => $e->getMessage()]);

            return $this->logResult($server, 'sync_clients', 'failed', 'Live sync failed: '.$e->getMessage(), [], $actor);
        }
    }

    public function createBackup(Server $server, ?User $actor = null): ServerBackup
    {
        $filename = 'backup_'.$server->id.'_'.now()->format('Ymd_His').'.backup';
        $status = 'completed';
        $notes = $server->mode === 'demo'
            ? 'Simulated configuration backup snapshot generated in Demo Mode.'
            : 'RouterOS backup requested via API.';

        if ($server->mode === 'live') {
            try {
                $client = $this->connectLive($server);
                $query = (new RouterOsQuery('/system/backup/save'))->equal('name', pathinfo($filename, PATHINFO_FILENAME));
                $client->query($query)->read();
            } catch (Throwable $e) {
                $status = 'failed';
                $notes = 'Live backup failed: '.$e->getMessage();
            }
        }

        $backup = ServerBackup::create([
            'server_id' => $server->id,
            'created_by' => $actor?->id,
            'backup_name' => $filename,
            'file_path' => 'backups/mikrotik/'.$filename,
            'file_size_kb' => $status === 'completed' ? random_int(180, 640) : 0,
            'mode' => $server->mode,
            'status' => $status,
            'notes' => $notes,
        ]);

        $this->logResult(
            $server,
            'backup',
            $status === 'completed' ? 'success' : 'failed',
            $notes,
            ['backup_id' => $backup->id, 'backup_name' => $filename],
            $actor
        );

        return $backup;
    }

    public function getImportPreview(Server $server): array
    {
        if ($server->mode === 'demo') {
            return [
                'mode' => 'demo',
                'simulated' => true,
                'secrets' => [
                    ['username' => 'demo_mirpur_101', 'profile' => '20Mbps-Home', 'remote_address' => '10.20.1.101', 'comment' => 'Demo Simulated User 1'],
                    ['username' => 'demo_mirpur_102', 'profile' => '30Mbps-Pro', 'remote_address' => '10.20.1.102', 'comment' => 'Demo Simulated User 2'],
                    ['username' => 'demo_uttara_103', 'profile' => '50Mbps-Turbo', 'remote_address' => '10.20.2.103', 'comment' => 'Demo Simulated User 3'],
                ],
            ];
        }

        try {
            $client = $this->connectLive($server);
            $rows = $client->query(new RouterOsQuery('/ppp/secret/print'))->read();

            return [
                'mode' => 'live',
                'simulated' => false,
                'secrets' => collect($rows)->map(fn ($r) => [
                    'username' => $r['name'] ?? '',
                    'profile' => $r['profile'] ?? 'default',
                    'remote_address' => $r['remote-address'] ?? null,
                    'comment' => $r['comment'] ?? null,
                ])->filter(fn ($r) => ! empty($r['username']))->values()->all(),
            ];
        } catch (Throwable $e) {
            return [
                'mode' => 'live',
                'simulated' => false,
                'error' => $e->getMessage(),
                'secrets' => [],
            ];
        }
    }

    protected function connectLive(Server $server): RouterOsClient
    {
        $config = (new RouterOsConfig)
            ->set('host', $server->host)
            ->set('user', (string) $server->username_encrypted)
            ->set('pass', (string) $server->password_encrypted)
            ->set('port', (int) $server->api_port)
            ->set('timeout', (int) ($server->timeout_seconds ?: 5));

        return new RouterOsClient($config);
    }

    protected function logResult(
        Server $server,
        string $operation,
        string $result,
        string $message,
        array $payload = [],
        ?User $actor = null,
        ?Client $client = null
    ): array {
        RouterOperationLog::create([
            'server_id' => $server->id,
            'client_id' => $client?->id,
            'requested_by' => $actor?->id,
            'operation' => $operation,
            'mode' => $server->mode,
            'result' => $result,
            'message' => $message,
            'payload' => $payload ?: null,
        ]);

        ActivityLogger::log(
            "mikrotik.{$operation}",
            "[{$server->name} / {$server->mode}] {$message}",
            $server,
            $payload,
            $actor
        );

        return array_merge([
            'success' => $result === 'success',
            'mode' => $server->mode,
            'simulated' => $server->mode === 'demo',
            'message' => $message,
        ], $payload);
    }
}
