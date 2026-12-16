<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Package;
use App\Models\RouterOperationLog;
use App\Models\Server;
use App\Models\ServerBackup;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RouterOS\Client as RouterOsClient;
use RouterOS\Config as RouterOsConfig;
use RouterOS\Query as RouterOsQuery;
use Throwable;

class MikroTikService
{
    protected function isDemoMode(Server $server): bool
    {
        return $server->mode === 'demo';
    }

    protected function isRestApiPort(Server $server): bool
    {
        return in_array((int) $server->api_port, [80, 443, 8080, 8443], true);
    }

    protected function restRequest(Server $server, string $path): array
    {
        $host = trim((string) $server->host);
        $port = (int) $server->api_port;
        $scheme = in_array($port, [443, 8443], true) ? 'https' : 'http';
        $portSuffix = in_array($port, [80, 443], true) ? '' : ":{$port}";
        $timeout = max(2, min(60, (int) ($server->timeout_seconds ?: config('services.mikrotik.timeout', 5))));

        $resp = Http::withBasicAuth(
            trim((string) $server->username_encrypted),
            trim((string) $server->password_encrypted)
        )
            ->withoutVerifying()
            ->timeout($timeout)
            ->connectTimeout($timeout)
            ->acceptJson()
            ->get("{$scheme}://{$host}{$portSuffix}/rest/".ltrim($path, '/'));

        if ($resp->failed()) {
            throw new \RuntimeException("RouterOS v7 REST API HTTP {$resp->status()}: ".$resp->body());
        }

        $json = $resp->json();

        return is_array($json) ? $json : [];
    }

    protected function formatConnectionError(Server $server, Throwable $e): string
    {
        $msg = $e->getMessage();
        $lower = strtolower($msg);
        if (str_contains($lower, 'timed out') || str_contains($lower, 'refused') || str_contains($lower, 'socket')) {
            return "{$msg} — Check MikroTik IP/port ({$server->host}:{$server->api_port}): ensure /ip/service 'api' (8728), 'api-ssl' (8729), or v7 REST 'www-ssl' (443) is enabled, 'Available From' allows this server IP, and /ip/firewall/filter permits TCP port {$server->api_port}.";
        }

        return $msg;
    }

    protected function buildRouterOsClient(Server $server): RouterOsClient
    {
        $host = trim((string) $server->host);
        $port = (int) ($server->api_port ?: 8728);
        $user = trim((string) $server->username_encrypted);
        $pass = trim((string) $server->password_encrypted);
        $timeout = max(2, min(60, (int) ($server->timeout_seconds ?: config('services.mikrotik.timeout', 5))));
        $ver = strtolower((string) $server->routeros_version);
        $isLegacy = str_contains($ver, '6.42')
            || str_contains($ver, '6.41')
            || str_contains($ver, '6.40')
            || str_contains($ver, 'legacy')
            || str_contains($ver, '6.43 or older');
        $useSsl = ($port === 8729);

        $baseParams = [
            'host' => $host,
            'user' => $user,
            'pass' => $pass,
            'port' => $port,
            'ssl' => $useSsl,
            'ssl_options' => $useSsl ? [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ] : [],
            'legacy' => $isLegacy,
            'timeout' => $timeout,
            'socket_timeout' => $timeout,
            'attempts' => 1,
        ];

        try {
            return new RouterOsClient(new RouterOsConfig($baseParams));
        } catch (Throwable $e) {
            // RouterOS v6.43 early builds may require legacy challenge auth if modern login fails
            if (! $isLegacy && str_contains($ver, '6.43') && ! str_contains($ver, '6.49') && str_contains(strtolower($e->getMessage()), 'login')) {
                $baseParams['legacy'] = true;

                return new RouterOsClient(new RouterOsConfig($baseParams));
            }

            throw $e;
        }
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
            if ($this->isRestApiPort($server)) {
                $resource = $this->restRequest($server, 'system/resource');
                $identityData = $this->restRequest($server, 'system/identity');
                $resources = [is_array($resource) ? $resource : []];
                $identity = $identityData['name'] ?? ($resources[0]['board-name'] ?? $server->name);
            } else {
                $client = $this->buildRouterOsClient($server);
                $resources = $client->query('/system/resource/print')->read();
                $identityRows = $client->query('/system/identity/print')->read();
                $identity = $identityRows[0]['name'] ?? $server->name;
            }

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
            $errMsg = $this->formatConnectionError($server, $e);
            $server->update([
                'connection_status' => 'error',
                'last_error' => $errMsg,
            ]);

            return $this->logResult(
                $server,
                'test_connection',
                'failed',
                'RouterOS connection failed: '.$errMsg,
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

            $this->applyLiveSessionsToClients($server, [], $secrets);

            $server->update([
                'connection_status' => 'demo',
                'last_synced_at' => now(),
                'last_error' => null,
            ]);

            return $this->logResult(
                $server,
                'sync_clients',
                'success',
                'Synced '.count($secrets)." PPPoE client(s) from {$server->name}.",
                ['secrets_count' => count($secrets), 'simulated' => true],
                $actor
            );
        }

        try {
            if ($this->isRestApiPort($server)) {
                $resource = $this->restRequest($server, 'system/resource');
                $identityData = $this->restRequest($server, 'system/identity');
                $resources = [is_array($resource) ? $resource : []];
                $routerIdentity = $identityData['name'] ?? $server->name;
                $profiles = $this->restRequest($server, 'ppp/profile');
                $rows = $this->restRequest($server, 'ppp/secret');
                $activeRows = $this->restRequest($server, 'ppp/active');
            } else {
                $client = $this->buildRouterOsClient($server);
                $identityRows = $client->query('/system/identity/print')->read();
                $resources = $client->query('/system/resource/print')->read();
                $routerIdentity = $identityRows[0]['name'] ?? $server->name;
                $profiles = $client->query('/ppp/profile/print')->read();
                $rows = null;
                $activeRows = null;
            }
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

            if ($rows === null) {
                $rows = $client->query('/ppp/secret/print')->read();
            }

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

            if ($activeRows === null) {
                $activeRows = $client->query('/ppp/active/print')->read();
            }
            $mappedActive = collect($activeRows)->map(fn ($r) => [
                'name' => $r['name'] ?? '',
                'address' => $r['address'] ?? null,
                'caller_id' => $r['caller-id'] ?? null,
                'uptime' => $r['uptime'] ?? null,
            ])->all();
            $this->applyLiveSessionsToClients($server, $mappedActive, $secrets);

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
            $errMsg = $this->formatConnectionError($server, $e);
            $server->update([
                'connection_status' => 'error',
                'last_error' => $errMsg,
            ]);

            return $this->logResult(
                $server,
                'sync_clients',
                'failed',
                'Sync failed for '.$server->host.': '.$errMsg,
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

            return array_values(array_unique($pkgProfiles));
        }

        try {
            $client = $this->buildRouterOsClient($server);
            $profiles = $client->query('/ppp/profile/print')->read();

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
            $client = $this->buildRouterOsClient($server);
            $query = (new RouterOsQuery('/ppp/secret/print'))->where('name', $username);
            $secrets = $client->query($query)->read();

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
                "Provisioned PPPoE secret '{$client->pppoe_username}' ({$payload['profile']}) on {$server->name}.",
                ['pppoe_username' => $client->pppoe_username, 'profile' => $payload['profile'] ?? 'default', 'simulated' => true],
                $actor,
                $client
            );
        }

        try {
            $ros = $this->buildRouterOsClient($server);
            $query = (new RouterOsQuery('/ppp/secret/add'))
                ->equal('name', $client->pppoe_username)
                ->equal('password', (string) ($payload['password'] ?? '123456'))
                ->equal('service', 'pppoe')
                ->equal('profile', (string) ($payload['profile'] ?? 'default'))
                ->equal('disabled', (string) ($payload['disabled'] ?? 'no'))
                ->equal('comment', (string) ($payload['comment'] ?? ('Code:'.$client->customer_id)));

            if (! empty($payload['remote-address'])) {
                $query->equal('remote-address', (string) $payload['remote-address']);
            }

            $ros->query($query)->read();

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
        $details = $this->getActiveSessionDetails($server, $username, $actor);

        return $details['caller_id'] ?? null;
    }

    /**
     * Fetch live active PPPoE session details from MikroTik for a specific username.
     *
     * @return array{online: bool, caller_id: ?string, address: ?string, uptime: ?string}|null
     */
    public function getActiveSessionDetails(Server $server, string $username, ?User $actor = null): ?array
    {
        if ($username === '' || $this->isDemoMode($server)) {
            return null;
        }

        try {
            if ($this->isRestApiPort($server)) {
                $rows = $this->restRequest($server, 'ppp/active?name='.rawurlencode($username));
            } else {
                $ros = $this->buildRouterOsClient($server);
                $query = (new RouterOsQuery('/ppp/active/print'))->where('name', $username);
                $rows = $ros->query($query)->read();
            }

            if (empty($rows)) {
                return ['online' => false, 'caller_id' => null, 'address' => null, 'uptime' => null];
            }

            $callerId = ! empty($rows[0]['caller-id']) ? trim((string) $rows[0]['caller-id']) : null;

            return [
                'online' => true,
                'caller_id' => ($callerId && $callerId !== 'N/A') ? $callerId : null,
                'address' => ! empty($rows[0]['address']) ? trim((string) $rows[0]['address']) : null,
                'uptime' => ! empty($rows[0]['uptime']) ? trim((string) $rows[0]['uptime']) : null,
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Sync live /ppp/active/print sessions into matching Client rows on a server.
     * Marks connected PPPoE users online with real MAC & IP; marks unconnected users offline without fake MAC.
     *
     * @param  array<int, array<string, mixed>>  $activeRows
     * @param  array<int, array<string, mixed>>  $secretRows
     */
    public function applyLiveSessionsToClients(Server $server, array $activeRows, array $secretRows = []): void
    {
        $activeByUser = collect($activeRows)
            ->filter(fn ($r) => ! empty($r['name']))
            ->keyBy(fn ($r) => strtolower(trim((string) $r['name'])));

        $secretByUser = collect($secretRows)
            ->filter(fn ($r) => ! empty($r['username']))
            ->keyBy(fn ($r) => strtolower(trim((string) $r['username'])));

        Client::where('server_id', $server->id)
            ->where('status', '!=', 'left')
            ->get()
            ->each(function (Client $client) use ($activeByUser, $secretByUser) {
                $uname = strtolower(trim((string) $client->pppoe_username));
                if ($uname === '') {
                    return;
                }

                $active = $activeByUser->get($uname);
                $secret = $secretByUser->get($uname);

                if ($active) {
                    $callerId = ! empty($active['caller_id']) && $active['caller_id'] !== '-' ? trim((string) $active['caller_id']) : null;
                    $liveIp = ! empty($active['address']) && $active['address'] !== '-' ? trim((string) $active['address']) : $client->ip_address;
                    $uptime = ! empty($active['uptime']) && $active['uptime'] !== '-' ? trim((string) $active['uptime']) : null;

                    $client->update([
                        'is_online' => true,
                        'online_status' => 'online',
                        'mikrotik_status' => 'active',
                        'mac_address' => $callerId,
                        'ip_address' => $liveIp,
                        'session_uptime' => $uptime,
                    ]);
                } else {
                    $logoutTime = ! empty($secret['last_logged_out']) && $secret['last_logged_out'] !== '01/01/1970 12:00 AM'
                        ? trim((string) $secret['last_logged_out'])
                        : $client->last_logout_at;

                    $client->update([
                        'is_online' => false,
                        'online_status' => 'offline',
                        'mikrotik_status' => (! empty($secret) && empty($secret['disabled'])) ? 'enabled' : 'offline',
                        'mac_address' => null,
                        'session_uptime' => null,
                        'last_logout_at' => $logoutTime,
                    ]);
                }
            });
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
                "PPPoE user {$client->pppoe_username} {$stateText} on {$server->name}.",
                ['pppoe_username' => $client->pppoe_username, 'enabled' => $enable, 'simulated' => true],
                $actor,
                $client
            );
        }

        try {
            $ros = $this->buildRouterOsClient($server);
            $secrets = $ros->query((new RouterOsQuery('/ppp/secret/print'))->where('name', $client->pppoe_username))->read();
            if (empty($secrets[0]['.id'])) {
                return ['success' => false, 'message' => "PPPoE user '{$client->pppoe_username}' not found on {$server->name}."];
            }

            $id = $secrets[0]['.id'];
            $ros->query((new RouterOsQuery('/ppp/secret/set'))
                ->equal('.id', $id)
                ->equal('disabled', $enable ? 'no' : 'yes')
            )->read();

            if (! $enable) {
                $actives = $ros->query((new RouterOsQuery('/ppp/active/print'))->where('name', $client->pppoe_username))->read();
                foreach ($actives as $act) {
                    if (! empty($act['.id'])) {
                        $ros->query((new RouterOsQuery('/ppp/active/remove'))->equal('.id', $act['.id']))->read();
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

    public function bindClientMac(Client $client, ?User $actor = null): array
    {
        $server = $client->server;
        if (! $server || ! $server->is_enabled || empty($client->pppoe_username)) {
            return ['success' => false, 'message' => "No active MikroTik server or PPPoE username for {$client->name}."];
        }

        $mac = trim((string) $client->mac_address);

        if ($this->isDemoMode($server)) {
            if ($mac === '') {
                return ['success' => false, 'message' => "Client {$client->pppoe_username} has no MAC address yet (must connect first)."];
            }
            $client->update(['mac_locked' => true]);

            return $this->logResult(
                $server,
                'bind_mac',
                'success',
                "Bound MAC {$mac} for {$client->pppoe_username} on {$server->name}.",
                ['pppoe_username' => $client->pppoe_username, 'caller_id' => $mac, 'simulated' => true],
                $actor,
                $client
            );
        }

        try {
            $ros = $this->buildRouterOsClient($server);
            if ($mac === '') {
                $actives = $ros->query((new RouterOsQuery('/ppp/active/print'))->where('name', $client->pppoe_username))->read();
                $mac = trim((string) ($actives[0]['caller-id'] ?? ($actives[0]['caller_id'] ?? '')));
            }

            if ($mac === '') {
                return ['success' => false, 'message' => "Cannot bind MAC for {$client->pppoe_username}: client is not currently connected with a caller-id MAC."];
            }

            $secrets = $ros->query((new RouterOsQuery('/ppp/secret/print'))->where('name', $client->pppoe_username))->read();
            if (empty($secrets[0]['.id'])) {
                return ['success' => false, 'message' => "PPPoE secret '{$client->pppoe_username}' not found on {$server->name}."];
            }

            $ros->query((new RouterOsQuery('/ppp/secret/set'))
                ->equal('.id', $secrets[0]['.id'])
                ->equal('caller-id', $mac)
            )->read();

            $client->update(['mac_address' => $mac, 'mac_locked' => true]);

            return $this->logResult(
                $server,
                'bind_mac',
                'success',
                "MAC Locked ({$mac}) as Caller-ID for {$client->pppoe_username} on {$server->name}.",
                ['pppoe_username' => $client->pppoe_username, 'caller_id' => $mac],
                $actor,
                $client
            );
        } catch (Throwable $e) {
            return $this->logResult(
                $server,
                'bind_mac',
                'failed',
                "Bind MAC failed for {$client->pppoe_username}: ".$e->getMessage(),
                [],
                $actor,
                $client
            );
        }
    }

    public function unbindClientMac(Client $client, ?User $actor = null, bool $clearLocalMac = true): array
    {
        $server = $client->server;
        $macUpdates = ['mac_locked' => false];
        if ($clearLocalMac) {
            $macUpdates['mac_address'] = null;
        }

        if (! $server || ! $server->is_enabled || empty($client->pppoe_username)) {
            $client->update($macUpdates);

            return ['success' => true, 'message' => "Unlocked MAC binding for {$client->name}."];
        }

        if ($this->isDemoMode($server)) {
            $client->update($macUpdates);

            return $this->logResult(
                $server,
                'unbind_mac',
                'success',
                "MAC Unlocked for {$client->pppoe_username} on {$server->name}.",
                ['pppoe_username' => $client->pppoe_username, 'simulated' => true],
                $actor,
                $client
            );
        }

        try {
            $ros = $this->buildRouterOsClient($server);
            $secrets = $ros->query((new RouterOsQuery('/ppp/secret/print'))->where('name', $client->pppoe_username))->read();
            if (! empty($secrets[0]['.id'])) {
                $ros->query((new RouterOsQuery('/ppp/secret/set'))
                    ->equal('.id', $secrets[0]['.id'])
                    ->equal('caller-id', '')
                )->read();
            }

            $client->update($macUpdates);

            return $this->logResult(
                $server,
                'unbind_mac',
                'success',
                "MAC Unlocked (Caller-ID cleared) for {$client->pppoe_username} on {$server->name}.",
                ['pppoe_username' => $client->pppoe_username],
                $actor,
                $client
            );
        } catch (Throwable $e) {
            return $this->logResult(
                $server,
                'unbind_mac',
                'failed',
                "Unbind MAC failed for {$client->pppoe_username}: ".$e->getMessage(),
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
        if (! $server->is_enabled) {
            return [
                'success' => false,
                'mode' => $server->mode ?: 'live',
                'simulated' => false,
                'sessions' => [],
                'message' => "Router {$server->name} is disabled.",
            ];
        }

        if ($this->isDemoMode($server)) {
            $clients = Client::with(['package', 'pop'])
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
                    'pop_name' => $client->pop?->name ?? '-',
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
            $this->logResult($server, 'fetch_active_sessions', 'success', 'Loaded '.count($sessions).' PPPoE session(s).', ['count' => count($sessions), 'simulated' => true], $actor);

            return [
                'success' => true,
                'mode' => 'demo',
                'simulated' => true,
                'sessions' => $sessions,
                'message' => 'Active PPPoE sessions loaded.',
            ];
        }

        try {
            $ros = $this->buildRouterOsClient($server);
            $active = $ros->query('/ppp/active/print')->read();

            $usernames = collect($active)->pluck('name')->filter()->values()->all();
            $clientMap = ! empty($usernames)
                ? Client::with(['package', 'pop'])->whereIn('pppoe_username', $usernames)->get()->keyBy(fn ($c) => strtolower((string) $c->pppoe_username))
                : collect();

            $sessions = collect($active)->map(function ($row) use ($clientMap) {
                $uName = (string) ($row['name'] ?? '-');
                $matchedClient = $clientMap->get(strtolower($uName));

                return [
                    'name' => $uName,
                    'client_name' => $matchedClient?->name ?? $uName,
                    'customer_id' => $matchedClient?->customer_id ?? '-',
                    'pop_name' => $matchedClient?->pop?->name ?? '-',
                    'service' => $row['service'] ?? 'pppoe',
                    'address' => $row['address'] ?? '-',
                    'caller_id' => $row['caller-id'] ?? '-',
                    'uptime' => $row['uptime'] ?? '-',
                    'rx_mbps' => null,
                    'tx_mbps' => null,
                    'profile' => $matchedClient?->package?->mikrotik_profile ?: ($matchedClient?->package?->name ?? '-'),
                    'simulated' => false,
                ];
            })->all();

            $server->update(['mode' => 'live', 'connection_status' => 'connected', 'last_synced_at' => now(), 'last_error' => null]);

            $cachedSecrets = Setting::where('key', "mikrotik_synced_secrets_{$server->id}")->first();
            $secretRows = $cachedSecrets && $cachedSecrets->value ? (json_decode($cachedSecrets->value, true) ?: []) : [];
            $this->applyLiveSessionsToClients($server, $sessions, $secretRows);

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
                'message' => "{$server->name} ({$server->host}:{$server->api_port}): ".$e->getMessage(),
            ];
        }
    }

    public function createBackup(Server $server, ?User $actor = null): ServerBackup
    {
        $filename = 'backup_'.$server->id.'_'.now()->format('Ymd_His').'.backup';
        $isDemo = $this->isDemoMode($server);
        $status = 'completed';
        $notes = $isDemo
            ? 'Configuration snapshot generated.'
            : 'RouterOS backup saved on router via API.';

        if (! $isDemo) {
            try {
                $ros = $this->buildRouterOsClient($server);
                $ros->query((new RouterOsQuery('/system/backup/save'))->equal('name', pathinfo($filename, PATHINFO_FILENAME)))->read();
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
                'username' => 'pppoe_user_'.$server->id.'01',
                'password' => 'PppPass#101',
                'service' => 'pppoe',
                'profile' => $defaultProfile,
                'caller_id' => 'D4:CA:6D:AA:10:01',
                'remote_address' => '10.10.99.101',
                'last_logged_out' => now()->subHours(3)->format('M/d/Y H:i:s'),
                'disabled' => false,
                'comment' => 'PPPoE Secret #1',
            ],
        ];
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
        $mode = $server->mode ?: config('services.mikrotik.mode', 'live');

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
