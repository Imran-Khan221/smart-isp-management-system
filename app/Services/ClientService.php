<?php

namespace App\Services;

use App\Models\Client;
use App\Models\CustomerRequest;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ClientService
{
    public function __construct(protected ?TariffService $tariffService = null)
    {
        $this->tariffService ??= app(TariffService::class);
    }
    public function generateCustomerId(): string
    {
        $existingCodes = Client::whereNotNull('customer_id')
            ->pluck('customer_id')
            ->map(function ($val) {
                $raw = trim((string) $val);

                return ctype_digit($raw) ? (int) $raw : 0;
            })
            ->filter(fn ($num) => $num > 0)
            ->all();

        $num = ! empty($existingCodes) ? (max($existingCodes) + 1) : 1;
        while (Client::where('customer_id', (string) $num)->exists()) {
            $num++;
        }

        return (string) $num;
    }

    public function createClient(array $data, ?User $actor = null): Client
    {
        return DB::transaction(function () use ($data, $actor) {
            $package = ! empty($data['package_id']) ? Package::findOrFail($data['package_id']) : null;
            $customerId = ! empty($data['customer_id']) ? $data['customer_id'] : $this->generateCustomerId();

            $userId = null;
            if (! empty($data['create_portal_account'])) {
                $customerRole = Role::where('name', 'customer')->firstOrFail();
                $username = ! empty($data['portal_username'])
                    ? $data['portal_username']
                    : strtolower(str_replace([' ', '-'], '', $customerId));
                $email = ! empty($data['email'])
                    ? $data['email']
                    : $username.'@client.smartisp.local';

                $portalUser = User::create([
                    'role_id' => $customerRole->id,
                    'name' => $data['name'],
                    'username' => $username,
                    'email' => $email,
                    'phone' => $data['phone'],
                    'status' => ($data['status'] ?? 'active') === 'left' ? 'inactive' : 'active',
                    'password' => Hash::make($data['portal_password'] ?? 'Customer@123'),
                ]);
                $userId = $portalUser->id;
            }

            $pop = ! empty($data['pop_id']) ? Pop::find($data['pop_id']) : null;
            $tariffTerms = $package ? $this->tariffService->resolvePackageForPop($pop, $package) : null;
            $monthlyFee = $data['monthly_fee'] ?? ($tariffTerms['selling_price'] ?? ($package?->monthly_price ?? 0));
            $buyingCost = (float) ($tariffTerms['buying_price'] ?? $monthlyFee);
            $validityDays = $tariffTerms['validity_days'] ?? ($package?->validity_days ?: 30);

            $client = Client::create([
                'user_id' => $userId,
                'pop_id' => $data['pop_id'] ?? null,
                'package_id' => $package?->id,
                'server_id' => $data['server_id'] ?? null,
                'assigned_technician_id' => $data['assigned_technician_id'] ?? null,
                'customer_id' => $customerId,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'nid_number' => $data['nid_number'] ?? null,
                'address' => $data['address'],
                'area' => $data['area'],
                'zone' => $data['zone'] ?? null,
                'sub_zone' => $data['sub_zone'] ?? null,
                'box' => $data['box'] ?? null,
                'olt' => $data['olt'] ?? null,
                'connection_type' => $data['connection_type'] ?? 'Optical Fiber',
                'protocol' => $data['protocol'] ?? 'PPPoE',
                'pppoe_username' => $data['pppoe_username'] ?? null,
                'pppoe_password_encrypted' => $data['pppoe_password'] ?? null,
                'ip_address' => $data['ip_address'] ?? null,
                'mac_address' => null,
                'installation_date' => $data['installation_date'] ?? now()->toDateString(),
                'subscription_start_date' => $data['subscription_start_date'] ?? now()->toDateString(),
                'monthly_fee' => $monthlyFee,
                'is_waiver' => (bool) ($data['is_waiver'] ?? false),
                'status' => $data['status'] ?? 'active',
                'is_online' => false,
                'online_status' => 'offline',
                'mikrotik_status' => 'offline',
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
                    'created_by' => $actor?->id,
                ]);

                if ($pop && $actor?->isPopUser() && $pop->pop_type === 'Prepaid' && $pop->fund_start && $client->status === 'active' && $buyingCost > 0) {
                    app(SubscriptionService::class)->deductPrepaidPopWallet(
                        $pop,
                        $package,
                        $client,
                        $buyingCost,
                        'IMP-'.$sub->id,
                        ! empty($tariffTerms['uses_tariff']),
                        $actor
                    );
                }
            }

            ActivityLogger::log('client.created', "Created client {$client->customer_id} ({$client->name})", $client, [], $actor);

            return $client;
        });
    }

    public function approveRequest(CustomerRequest $request, array $extra, User $actor): Client
    {
        return DB::transaction(function () use ($request, $extra, $actor) {
            $client = $this->createClient(array_merge([
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'address' => $request->address,
                'area' => $request->area,
                'pop_id' => $extra['pop_id'] ?? $request->pop_id,
                'package_id' => $extra['package_id'] ?? $request->package_id,
                'server_id' => $extra['server_id'] ?? null,
                'connection_type' => $extra['connection_type'] ?? $request->connection_type,
                'pppoe_username' => $extra['pppoe_username'] ?? null,
                'pppoe_password' => $extra['pppoe_password'] ?? null,
                'create_portal_account' => (bool) ($extra['create_portal_account'] ?? true),
                'status' => 'active',
            ], $extra), $actor);

            $request->update([
                'status' => 'approved',
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'converted_client_id' => $client->id,
            ]);

            ActivityLogger::log('request.approved', "Approved request {$request->request_number} into client {$client->customer_id}", $request, [], $actor);

            return $client;
        });
    }

    public function rejectRequest(CustomerRequest $request, string $reason, User $actor): CustomerRequest
    {
        $request->update([
            'status' => 'rejected',
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'rejection_reason' => $reason,
        ]);

        ActivityLogger::log('request.rejected', "Rejected request {$request->request_number}: {$reason}", $request, [], $actor);

        return $request;
    }
}
