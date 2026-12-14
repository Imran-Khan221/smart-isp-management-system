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
    public function testConnection(Server $server, ?User $actor = null): array
    {
        if (! $server->is_enabled) {
            return $this->logResult($server, 'test_connection', 'failed', 'Server is disabled in configuration.', [], $actor);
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

    public function toggleClientSecret(Client $client, bool $enable, ?User $actor = null): array
    {
        $server = $client->server;
        if (! $server || ! $server->is_enabled || empty($client->pppoe_username)) {
            return ['success' => false, 'message' => 'No active MikroTik server or PPPoE username linked to this client.'];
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

            $stateText = $enable ? 'enabled' : 'disabled';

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
        try {
            $syncRes = $this->syncServer($server);
            $cached = Setting::where('key', "mikrotik_synced_secrets_{$server->id}")->first();
            $secrets = $cached && $cached->value ? (json_decode($cached->value, true) ?: []) : [];

            return [
                'mode' => 'live',
                'simulated' => false,
                'error' => $syncRes['success'] ? null : $syncRes['message'],
                'secrets' => $secrets,
            ];
        } catch (Throwable $e) {
            $cached = Setting::where('key', "mikrotik_synced_secrets_{$server->id}")->first();
            $secrets = $cached && $cached->value ? (json_decode($cached->value, true) ?: []) : [];

            return [
                'mode' => 'live',
                'simulated' => false,
                'error' => $e->getMessage(),
                'secrets' => $secrets,
            ];
        }
    }

    public function fetchActiveConnections(Server $server, ?User $actor = null): array
    {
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
        $status = 'completed';
        $notes = 'RouterOS backup saved on router via API.';

        try {
            $this->executeRouterOsCommand($server, '/system/backup/save', ['=name='.pathinfo($filename, PATHINFO_FILENAME)]);
        } catch (Throwable $e) {
            $status = 'failed';
            $notes = 'Live backup failed: '.$e->getMessage();
        }

        $backup = ServerBackup::create([
            'server_id' => $server->id,
            'created_by' => $actor?->id,
            'backup_name' => $filename,
            'file_path' => 'backups/mikrotik/'.$filename,
            'file_size_kb' => $status === 'completed' ? 256 : 0,
            'mode' => 'live',
            'status' => $status,
            'notes' => $notes,
        ]);

        $this->logResult($server, 'backup', $status === 'completed' ? 'success' : 'failed', $notes, ['backup_id' => $backup->id], $actor);

        return $backup;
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
        RouterOperationLog::create([
            'server_id' => $server->id,
            'client_id' => $client?->id,
            'requested_by' => $actor?->id,
            'operation' => $operation,
            'mode' => 'live',
            'result' => $result,
            'message' => $message,
            'payload' => $payload ?: null,
        ]);

        ActivityLogger::log(
            "mikrotik.{$operation}",
            "[{$server->name} / live] {$message}",
            $server,
            $payload,
            $actor
        );

        return array_merge([
            'success' => $result === 'success',
            'mode' => 'live',
            'simulated' => false,
            'message' => $message,
        ], $payload);
    }
}
