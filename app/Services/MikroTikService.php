public function toggleClientSecret(Client $client, bool $enable, ?User $actor = null): array
    {
        $server =$client->server;
        if (! $server || ! $server->is_enabled \vert{}\vert{} empty($client->pppoe_username)) {
            return ['success' => false, 'message' => 'No active MikroTik server or PPPoE username linked to this client.'];
        }

        try {
            $secrets =$this->executeRouterOsCommand($server, '/ppp/secret/print', ['?name='.$client->pppoe_username]);
            if (empty($secrets[0]['.id'])) {
                return ['success' => false, 'message' => "PPPoE user '{$client->pppoe_username}' not found on {$server->name}."];
            }

            $id =$secrets[0]['.id'];
            $this->executeRouterOsCommand($server, '/ppp/secret/set', [
                '=.id='.$id,
                '=disabled='.($enable ? 'no' : 'yes'),
            ]);

            // If disabling, kick active session immediately so internet stops right away
            if (! $enable) {
                $actives =$this->executeRouterOsCommand($server, '/ppp/active/print', ['?name='.$client->pppoe_username]);
                foreach ($actives as$act) {
                    if (! empty($act['.id'])) {$this->executeRouterOsCommand($server, '/ppp/active/remove', ['=.id='.$act['.id']]);
                    }
                }
            }

            $stateText =$enable ? 'enabled' : 'disabled';

            return $this->logResult($server,
                'toggle_client',
                'success',
                "PPPoE user {$client->pppoe_username} {$stateText} on {$server->name}.",
                ['pppoe_username' => $client->pppoe_username, 'enabled' =>$enable],
                $actor,$client
            );
        } catch (Throwable $e) {
            return $this->logResult($server,
                'toggle_client',
                'failed',
                "MikroTik toggle failed for {$client->pppoe_username}: ".$e->getMessage(),
                [],
                $actor,$client
            );
        }
    }
