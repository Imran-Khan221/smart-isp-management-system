<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Package;
use App\Models\RouterOperationLog;
use App\Models\Server;
use App\Models\ServerBackup;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Str;
use Throwable;

class MikroTikService
{
    protected function isDemoMode(Server $server): bool
    {
        return ($server->mode ?: config('services.mikrotik.mode', 'demo')) === 'demo';
    }

    public function testConnection(Server $server, ?User $actor = null): array
    {
        if (! $server->is_enabled) {
            return $this->logResult($server, 'test_connection', 'failed', 'Server is disabled in configuration.', [], $actor);
        }

        if ($this->isDemoMode($server)) {
            $server->update([
                'connection_status' => 'demo',
                'last_synced_at' => now(),
                'last_error' => null,
            ]);

            return $this->logResult(
                $server,
                'test_connection',
                'success',
                "Demo Mode connected ({$server->name} at {$server->host}:{$server->api_port}).",
                ['simulated' => true, 'identity' => $server->name],
                $actor
            );
        }

        try {
            $resources = $this->executeRouterOsCommand($server, '/system/resource/print');
            $identityRows = $this->executeRouterOsCommand($server, '/system/identity/print');
            $identity = $identityRows[0]['name'] ?? $server->name;

            $server->update([
                'mode' => 'live',
                'connection_status' => 'connected',
                'last_synced_at' => now(),
                'last_error' => null,
                'routeros_version' => $resources[0]['version'] ?? $server->routeros_version,
            ]);

            return $this->logResult(
                $server,
                'test_connection',
                'success',
                "Live MikroTik Connected ({$identity}) at {$server->host}:{$server->api_port}.",
                ['simulated' => false, 'identity' => $identity, 'resources' => $resources[0] ?? []],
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
                'RouterOS connection failed: '.$e->getMessage(),
                ['simulated' => false],
                $actor
            );
        }
    }

    public function syncServer(Server $server, ?User $actor = null): array
    {
        if (! $server->is_enabled) {
            return $this->logResult($server, 'sync_clients', 'failed', 'Server is disabled in configuration.', [], $actor);
        }

        if ($this->isDemoMode($server)) {
            $secrets = $this->buildDemoSecrets($server);

            Setting::updateOrCreate(
                ['key' => "mikrotik_synced_secrets_{$server->id}"],
                ['group' => 'mikrotik', 'value' => json_encode($secrets)]
            );

            $server->update([
                'connection_status' => 'demo',
                'last_synced_at' => now(),
                'last_error' => null,
            ]);

            return $this->logResult(
                $server,
                'sync_clients',
                'success',
                'Demo Mode synced '.count($secrets)." simulated PPPoE client(s) from {$server->name}.",
                ['secrets_count' => count($secrets), 'simulated' => true],
                $actor
            );
        }

        try {
            $identityRows = $this->executeRouterOsCommand($server, '/system/identity/print');
            $resources = $this->executeRouterOsCommand($server, '/system/resource/print');
            $routerIdentity = $identityRows[0]['name'] ?? $server->name;

            $profiles = $this->executeRouterOsCommand($server, '/ppp/profile/print');
            $syncedProfilesCount = 0;

            foreach ($profiles as $prof) {
                $profName = trim((string) ($prof['name'] ?? ''));
                if ($profName === '' || in_array(strtolower($profName), ['default', 'default-encryption'], true)) {
                    continue;
                }

                $mbps = 10;
                $rateLimit = (string) ($prof['rate-limit'] ?? '');
                if (preg_match('/(\d+)\s*[mM]/', $rateLimit, $m)) {
                    $mbps = max(1, (int) $m[1]);
                } elseif (preg_match('/(\d+)\s*[mM]/', $profName, $m)) {
                    $mbps = max(1, (int) $m[1]);
                }

                $price = 500;
                if (preg_match('/(\d{3,5})\s*(?:tk|bdt)?/i', $profName, $pm)) {
                    $price = (float) $pm[1];
                }

                Package::firstOrCreate(
                    ['name' => $profName],
                    [
                        'code' => 'MK-'.strtoupper(Str::random(5)),
                        'download_speed_mbps' => $mbps,
                        'upload_speed_mbps' => $mbps,
                        'monthly_price' => $price,
                        'installation_fee' => 0,
                        'validity_days' => 30,
                        'mikrotik_profile' => $profName,
                        'description' => "Auto-synced from MikroTik ({$routerIdentity})".($rateLimit ? " | Rate: {$rateLimit}" : ''),
                        'status' => 'active',
                    ]
                );
                $syncedProfilesCount++;
            }

            $rows = $this->executeRouterOsCommand($server, '/ppp/secret/print');

            $secrets = collect($rows)->map(function ($r) {
                return [
                    'username' => $r['name'] ?? '',
                    'password' => $r['password'] ?? '',
                    'service' => $r['service'] ?? 'pppoe',
                    'profile' => $r['profile'] ?? 'default',
                    'caller_id' => $r['caller-id'] ?? ($r['caller_id'] ?? 'N/A'),
                    'remote_address' => $r['remote-address'] ?? null,
                    'last_logged_out' => $r['last-logged-out'] ?? '01/01/1970 12:00 AM',
                    'disabled' => ($r['disabled'] ?? 'false') === 'true',
                    'comment' => $r['comment'] ?? null,
                ];
            })->filter(fn ($r) => ! empty($r['username']))->values()->all();

            Setting::updateOrCreate(
                ['key' => "mikrotik_synced_secrets_{$server->id}"],
                ['group' => 'mikrotik', 'value' => json_encode($secrets)]
            );

            $server->update([
                'mode' => 'live',
                'connection_status' => 'connected',
                'routeros_version' => $resources[0]['version'] ?? $server->routeros_version,
                'last_synced_at' => now(),
                'last_error' => null,
            ]);

            return $this->logResult(
                $server,
                'sync_clients',
                'success',
                "Auto-synced {$syncedProfilesCount} profile(s) and ".count($secrets)." PPPoE client(s) from {$routerIdentity} ({$server->host}).",
                ['secrets_count' => count($secrets), 'profiles_count' => $syncedProfilesCount, 'simulated' => false],
                $actor
            );
        } catch (Throwable $e) {
            $server->update([
                'connection_status' => 'error',
                'last_error' => $e->getMessage(),
            ]);

            return $this->logResult(
                $server,
                'sync_clients',
                'failed',
                'Sync failed for '.$server->host.': '.$e->getMessage(),
                ['simulated' => false],
                $actor
            );
        }
    }

    public function getServerPppProfiles(Server $server, ?User $actor = null): array
    {
        if ($this->isDemoMode($server)) {
            $pkgProfiles = Package::whereNotNull('mikrotik_profile')
                ->where('mikrotik_profile', '!=', '')
                ->pluck('mikrotik_profile')
                ->all();

            return ! empty($pkgProfiles)
                ? array_values(array_unique($pkgProfiles))
                : ['15M-Home', '25M-Plus', '40M-Pro', '60M-Turbo', '100M-Corp'];
        }

        try {
            $profiles = $this->executeRouterOsCommand($server, '/ppp/profile/print');

            return collect($profiles)
                ->pluck('name')
                ->filter()
                ->values()
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    public function secretExists(Server $server, string $username, ?User $actor = null): bool
    {
        if ($username === '' || $this->isDemoMode($server)) {
            return false;
        }

        try {
            $secrets = $this->executeRouterOsCommand($server, '/ppp/secret/print', ['?name='.$username]);

            return ! empty($secrets);
        } catch (Throwable) {
            return false;
        }
    }

    public function addPppoeSecret(Client $client, array $payload, ?User $actor = null): array
    {
        $server = $payload['server'] ?? $client->server;
        if (! $server || ! $server->is_enabled || empty($client->pppoe_username)) {
            return ['success' => false, 'message' => 'No active MikroTik server or PPPoE username linked.'];
        }

        if ($this->isDemoMode($server)) {
            return $this->logResult(
                $server,
                'create_client',
                'success',
                "Demo Mode provisioned PPPoE secret '{$client->pppoe_username}' ({$payload['profile']}) on {$server->name}.",
                ['pppoe_username' => $client->pppoe_username, 'profile' => $payload['profile'] ?? 'default', 'simulated' => true],
                $actor,
                $client
            );
        }

        try {
            $params = [
                '=name='.$client->pppoe_username,
                '=password='.($payload['password'] ?? '123456'),
                '=service=pppoe',
                '=profile='.($payload['profile'] ?? 'default'),
                '=disabled='.($payload['disabled'] ?? 'no'),
                '=comment='.($payload['comment'] ?? ('Code:'.$client->customer_id)),
            ];
            if (! empty($payload['remote-address'])) {
                $params[] = '=remote-address='.$payload['remote-address'];
            }
            $this->executeRouterOsCommand($server, '/ppp/secret/add', $params);

            return $this->logResult(
                $server,
                'create_client',
                'success',
                "Live PPPoE secret '{$client->pppoe_username}' created on {$server->name}.",
                ['pppoe_username' => $client->pppoe_username, 'simulated' => false],
                $actor,
                $client
            );
        } catch (Throwable $e) {
            return $this->logResult(
                $server,
                'create_client',
                'failed',
                "Failed to provision PPPoE secret '{$client->pppoe_username}': ".$e->getMessage(),
                ['simulated' => false],
                $actor,
                $client
            );
        }
    }

    public function getActiveSecretCallerId(Server $server, string $username, ?User $actor = null): ?string
    {
        if ($username === '') {
            return null;
        }

        if ($this->isDemoMode($server)) {
            return null;
        }

        try {
            $rows = $this->executeRouterOsCommand($server, '/ppp/active/print', ['?name='.$username]);

            return ! empty($rows[0]['caller-id']) ? trim((string) $rows[0]['caller-id']) : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function toggleClientSecret(Client $client, bool $enable, ?User $actor = null): array
    {
        $server = $client->server;
        if (! $server || ! $server->is_enabled || empty($client->pppoe_username)) {
            return ['success' => false, 'message' => 'No active MikroTik server or PPPoE username linked to this client.'];
        }

        $stateText = $enable ? 'enabled' : 'disabled';

        if ($this->isDemoMode($server)) {
            return $this->logResult(
                $server,
                'toggle_client',
                'success',
                "Demo Mode: PPPoE user {$client->pppoe_username} {$stateText} on {$server->name}.",
                ['pppoe_username' => $client->pppoe_username, 'enabled' => $enable, 'simulated' => true],
                $actor,
                $client
            );
        }

        try {
            $secrets = $this->executeRouterOsCommand($server, '/ppp/secret/print', ['?name='.$client->pppoe_username]);
            if (empty($secrets[0]['.id'])) {
                return ['success' => false, 'message' => "PPPoE user '{$client->pppoe_username}' not found on {$server->name}."];
            }

            $id = $secrets[0]['.id'];
            $this->executeRouterOsCommand($server, '/ppp/secret/set', [
                '=.id='.$id,
                '=disabled='.($enable ? 'no' : 'yes'),
            ]);

            if (! $enable) {
                $actives = $this->executeRouterOsCommand($server, '/ppp/active/print', ['?name='.$client->pppoe_username]);
                foreach ($actives as $act) {
                    if (! empty($act['.id'])) {
                        $this->executeRouterOsCommand($server, '/ppp/active/remove', ['=.id='.$act['.id']]);
                    }
                }
            }

            return $this->logResult(
                $server,
                'toggle_client',
                'success',
                "PPPoE user {$client->pppoe_username} {$stateText} on {$server->name}.",
                ['pppoe_username' => $client->pppoe_username, 'enabled' => $enable],
                $actor,
                $client
            );
        } catch (Throwable $e) {
            return $this->logResult(
                $server,
                'toggle_client',
                'failed',
                "MikroTik toggle failed for {$client->pppoe_username}: ".$e->getMessage(),
                [],
                $actor,
                $client
            );
        }
    }

    public function getImportPreview(Server $server): array
    {
        $isDemo = $this->isDemoMode($server);

        try {
            $syncRes = $this->syncServer($server);
            $cached = Setting::where('key', "mikrotik_synced_secrets_{$server->id}")->first();
            $secrets = $cached && $cached->value ? (json_decode($cached->value, true) ?: []) : [];

            return [
                'mode' => $isDemo ? 'demo' : 'live',
                'simulated' => $isDemo,
                'error' => $syncRes['success'] ? null : $syncRes['message'],
                'secrets' => $secrets,
            ];
        } catch (Throwable $e) {
            $cached = Setting::where('key', "mikrotik_synced_secrets_{$server->id}")->first();
            $secrets = $cached && $cached->value ? (json_decode($cached->value, true) ?: []) : [];

            return [
                'mode' => $isDemo ? 'demo' : 'live',
                'simulated' => $isDemo,
                'error' => $e->getMessage(),
                'secrets' => $secrets,
            ];
        }
    }

    public function fetchActiveConnections(Server $server, ?User $actor = null): array
    {
        if ($this->isDemoMode($server)) {
            $clients = Client::with('package')
                ->where('server_id', $server->id)
                ->where('status', 'active')
                ->take(20)
                ->get();

            $sessions = $clients->map(function (Client $client, int $idx) {
                $speed = (int) ($client->package?->download_speed_mbps ?? 20);

                return [
                    'name' => $client->pppoe_username ?: strtolower($client->customer_id),
                    'client_name' => $client->name,
                    'customer_id' => $client->customer_id,
                    'service' => 'pppoe',
                    'address' => $client->ip_address ?: '10.10.1.'.(30 + $idx),
                    'caller_id' => $client->mac_address ?: sprintf('D4:CA:6D:10:%02X:%02X', $idx + 1, $idx + 20),
                    'uptime' => ($idx + 1).'d '.(($idx * 3) % 24).'h '.(($idx * 11) % 60).'m',
                    'rx_mbps' => round(min($speed, max(1.2, ($speed * 0.45) + ($idx % 4))), 1),
                    'tx_mbps' => round(min($speed, max(0.4, ($speed * 0.15) + ($idx % 2))), 1),
                    'profile' => $client->package?->mikrotik_profile ?: ($client->package?->name ?? 'default'),
                    'simulated' => true,
                ];
            })->all();

            $server->update(['connection_status' => 'demo', 'last_synced_at' => now(), 'last_error' => null]);
            $this->logResult($server, 'fetch_active_sessions', 'success', 'Demo Mode loaded '.count($sessions).' simulated PPPoE session(s).', ['count' => count($sessions), 'simulated' => true], $actor);

            return [
                'success' => true,
                'mode' => 'demo',
                'simulated' => true,
                'sessions' => $sessions,
                'message' => 'Demo Mode active PPPoE sessions loaded (simulated from assigned clients).',
            ];
        }

        try {
            $active = $this->executeRouterOsCommand($server, '/ppp/active/print');
            $sessions = collect($active)->map(fn ($row) => [
                'name' => $row['name'] ?? '-',
                'client_name' => $row['name'] ?? '-',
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

            $server->update(['mode' => 'live', 'connection_status' => 'connected', 'last_synced_at' => now(), 'last_error' => null]);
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

    public function createBackup(Server $server, ?User $actor = null): ServerBackup
    {
        $filename = 'backup_'.$server->id.'_'.now()->format('Ymd_His').'.backup';
        $isDemo = $this->isDemoMode($server);
        $status = 'completed';
        $notes = $isDemo
            ? 'Demo Mode configuration snapshot generated.'
            : 'RouterOS backup saved on router via API.';

        if (! $isDemo) {
            try {
                $this->executeRouterOsCommand($server, '/system/backup/save', ['=name='.pathinfo($filename, PATHINFO_FILENAME)]);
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
            'file_size_kb' => $status === 'completed' ? ($isDemo ? 128 : 256) : 0,
            'mode' => $isDemo ? 'demo' : 'live',
            'status' => $status,
            'notes' => $notes,
        ]);

        $this->logResult($server, 'backup', $status === 'completed' ? 'success' : 'failed', $notes, ['backup_id' => $backup->id, 'simulated' => $isDemo], $actor);

        return $backup;
    }

    protected function buildDemoSecrets(Server $server): array
    {
        $cached = Setting::where('key', "mikrotik_synced_secrets_{$server->id}")->first();
        $existing = $cached && $cached->value ? (json_decode($cached->value, true) ?: []) : [];
        if (! empty($existing)) {
            return $existing;
        }

        $defaultProfile = Package::where('status', 'active')->value('mikrotik_profile') ?? '25M-Plus';

        return [
            [
                'username' => 'demo_user_'.$server->id.'01',
                'password' => 'Demo@101',
                'service' => 'pppoe',
                'profile' => $defaultProfile,
                'caller_id' => 'D4:CA:6D:AA:10:01',
                'remote_address' => '10.10.99.101',
                'last_logged_out' => now()->subHours(3)->format('M/d/Y H:i:s'),
                'disabled' => false,
                'comment' => 'Demo Router Secret #1',
            ],
            [
                'username' => 'demo_user_'.$server->id.'02',
                'password' => 'Demo@102',
                'service' => 'pppoe',
                'profile' => $defaultProfile,
                'caller_id' => 'D4:CA:6D:AA:10:02',
                'remote_address' => '10.10.99.102',
                'last_logged_out' => now()->subDays(1)->format('M/d/Y H:i:s'),
                'disabled' => false,
                'comment' => 'Demo Router Secret #2',
            ],
        ];
    }

    protected function executeRouterOsCommand(Server $server, string $command, array $params = []): array
    {
        $host = trim((string) $server->host);
        $port = (int) ($server->api_port ?: 8728);
        $user = trim((string) $server->username_encrypted);
        $pass = trim((string) $server->password_encrypted);
        $timeout = max(3, min(15, (int) ($server->timeout_seconds ?: 8)));

        $errno = 0;
        $errstr = '';
        $socket = @fsockopen($host, $port, $errno, $errstr, $timeout);

        if (! $socket) {
            throw new \RuntimeException("Cannot reach {$host}:{$port} ({$errstr} #{$errno}). Ensure Public IP & API port 8728 are open.");
        }

        stream_set_timeout($socket, $timeout);

        try {
            $this->writeWord($socket, '/login');
            $this->writeWord($socket, '=name='.$user);
            $this->writeWord($socket, '=password='.$pass);
            $this->writeWord($socket, '');

            $loginResp = $this->readResponse($socket);
            $firstReply = $loginResp[0] ?? [];

            if (($firstReply['!type'] ?? '') === '!trap') {
                throw new \RuntimeException($firstReply['message'] ?? 'Invalid MikroTik API username or password.');
            }

            if (! empty($firstReply['ret'])) {
                $chal = pack('H*', $firstReply['ret']);
                $md5 = md5(chr(0).$pass.$chal);
                $this->writeWord($socket, '/login');
                $this->writeWord($socket, '=name='.$user);
                $this->writeWord($socket, '=response=00'.$md5);
                $this->writeWord($socket, '');

                $chalResp = $this->readResponse($socket);
                if (($chalResp[0]['!type'] ?? '') === '!trap') {
                    throw new \RuntimeException($chalResp[0]['message'] ?? 'Invalid MikroTik API credentials.');
                }
            }

            $this->writeWord($socket, $command);
            foreach ($params as $p) {
                $this->writeWord($socket, $p);
            }
            $this->writeWord($socket, '');

            $rows = $this->readResponse($socket);
            $records = [];
            foreach ($rows as $row) {
                if (($row['!type'] ?? '') === '!trap') {
                    throw new \RuntimeException($row['message'] ?? 'RouterOS command error.');
                }
                if (($row['!type'] ?? '') === '!re') {
                    unset($row['!type']);
                    $records[] = $row;
                }
            }

            return $records;
        } finally {
            @fclose($socket);
        }
    }

    private function writeWord($socket, string $word): void
    {
        $len = strlen($word);
        if ($len < 0x80) {
            fwrite($socket, chr($len));
        } elseif ($len < 0x4000) {
            $len |= 0x8000;
            fwrite($socket, chr(($len >> 8) & 0xFF).chr($len & 0xFF));
        } elseif ($len < 0x200000) {
            $len |= 0xC00000;
            fwrite($socket, chr(($len >> 16) & 0xFF).chr(($len >> 8) & 0xFF).chr($len & 0xFF));
        } elseif ($len < 0x10000000) {
            $len |= 0xE0000000;
            fwrite($socket, chr(($len >> 24) & 0xFF).chr(($len >> 16) & 0xFF).chr(($len >> 8) & 0xFF).chr($len & 0xFF));
        } else {
            fwrite($socket, chr(0xF0).chr(($len >> 24) & 0xFF).chr(($len >> 16) & 0xFF).chr(($len >> 8) & 0xFF).chr($len & 0xFF));
        }
        if ($len > 0) {
            fwrite($socket, $word);
        }
    }

    private function readWord($socket): string
    {
        $byte = fread($socket, 1);
        if ($byte === '' || $byte === false) {
            return '';
        }
        $len = ord($byte);
        if (($len & 0x80) === 0x00) {
            // 1 byte
        } elseif (($len & 0xC0) === 0x80) {
            $len &= ~0xC0;
            $len = ($len << 8) + ord(fread($socket, 1));
        } elseif (($len & 0xE0) === 0xC0) {
            $len &= ~0xE0;
            $len = ($len << 8) + ord(fread($socket, 1));
            $len = ($len << 8) + ord(fread($socket, 1));
        } elseif (($len & 0xF0) === 0xE0) {
            $len &= ~0xF0;
            $len = ($len << 8) + ord(fread($socket, 1));
            $len = ($len << 8) + ord(fread($socket, 1));
            $len = ($len << 8) + ord(fread($socket, 1));
        } elseif ($len === 0xF0) {
            $len = ord(fread($socket, 1));
            $len = ($len << 8) + ord(fread($socket, 1));
            $len = ($len << 8) + ord(fread($socket, 1));
            $len = ($len << 8) + ord(fread($socket, 1));
        }

        $word = '';
        while (strlen($word) < $len) {
            $chunk = fread($socket, $len - strlen($word));
            if ($chunk === '' || $chunk === false) {
                break;
            }
            $word .= $chunk;
        }

        return $word;
    }

    private function readResponse($socket): array
    {
        $responses = [];
        $current = [];

        while (true) {
            $word = $this->readWord($socket);
            if ($word === '') {
                if (! empty($current)) {
                    $responses[] = $current;
                    if (($current['!type'] ?? '') === '!done') {
                        break;
                    }
                    $current = [];
                } else {
                    $meta = stream_get_meta_data($socket);
                    if ($meta['timed_out'] || $meta['eof']) {
                        break;
                    }
                }

                continue;
            }

            if (in_array($word, ['!done', '!trap', '!re', '!fatal'], true)) {
                $current['!type'] = $word;
            } elseif (str_starts_with($word, '=')) {
                $parts = explode('=', substr($word, 1), 2);
                if (count($parts) === 2) {
                    $current[$parts[0]] = $parts[1];
                }
            }
        }

        return $responses;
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
        $mode = $server->mode ?: config('services.mikrotik.mode', 'demo');

        RouterOperationLog::create([
            'server_id' => $server->id,
            'client_id' => $client?->id,
            'requested_by' => $actor?->id,
            'operation' => $operation,
            'mode' => $mode,
            'result' => $result,
            'message' => $message,
            'payload' => $payload ?: null,
        ]);

        ActivityLogger::log(
            "mikrotik.{$operation}",
            "[{$server->name} / {$mode}] {$message}",
            $server,
            $payload,
            $actor
        );

        return array_merge([
            'success' => $result === 'success',
            'mode' => $mode,
            'simulated' => $mode === 'demo',
            'message' => $message,
        ], $payload);
    }
}
