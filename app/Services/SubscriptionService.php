<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function assignSubscription(Client $client, Package $package, array $data, ?User $actor = null): Subscription
    {
        return DB::transaction(function () use ($client, $package, $data, $actor) {
            // Mark any existing active subscription as superseded if upgrading/downgrading/replacing
            $existingActive = $client->subscriptions()->where('status', 'active')->first();
            if ($existingActive) {
                $newStatus = 'cancelled';
                if ((float) $package->monthly_price > (float) $existingActive->agreed_price) {
                    $newStatus = 'upgraded';
                } elseif ((float) $package->monthly_price < (float) $existingActive->agreed_price) {
                    $newStatus = 'downgraded';
                }
                $existingActive->update(['status' => $newStatus]);
            }

            $startDate = Carbon::parse($data['start_date'] ?? now());
            $cycle = $data['billing_cycle'] ?? 'monthly';
            $days = match ($cycle) {
                'quarterly' => 90,
                'yearly' => 365,
                default => $package->validity_days ?: 30,
            };
            $expiryDate = ! empty($data['expiry_date'])
                ? Carbon::parse($data['expiry_date'])
                : $startDate->copy()->addDays($days);

            $agreedPrice = $data['agreed_price'] ?? $package->monthly_price;

            $subscription = Subscription::create([
                'client_id' => $client->id,
                'package_id' => $package->id,
                'start_date' => $startDate->toDateString(),
                'expiry_date' => $expiryDate->toDateString(),
                'billing_cycle' => $cycle,
                'agreed_price' => $agreedPrice,
                'status' => $data['status'] ?? 'active',
                'auto_renew' => (bool) ($data['auto_renew'] ?? true),
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor?->id,
            ]);

            $client->update([
                'package_id' => $package->id,
                'monthly_fee' => $agreedPrice,
                'subscription_start_date' => $startDate->toDateString(),
            ]);

            ActivityLogger::log(
                'subscription.assigned',
                "Assigned package {$package->name} to {$client->customer_id} (৳{$agreedPrice})",
                $subscription,
                [],
                $actor
            );

            return $subscription;
        });
    }

    public function renewSubscription(Subscription $subscription, ?User $actor = null): Subscription
    {
        return DB::transaction(function () use ($subscription, $actor) {
            $package = $subscription->package;
            $baseDate = $subscription->expiry_date->isFuture() ? $subscription->expiry_date : now();
            $days = match ($subscription->billing_cycle) {
                'quarterly' => 90,
                'yearly' => 365,
                default => $package?->validity_days ?: 30,
            };

            $subscription->update([
                'expiry_date' => Carbon::parse($baseDate)->addDays($days)->toDateString(),
                'status' => 'active',
            ]);

            $subscription->client?->update(['status' => 'active']);

            ActivityLogger::log(
                'subscription.renewed',
                "Renewed subscription #{$subscription->id} for {$subscription->client?->customer_id} until {$subscription->expiry_date->format('Y-m-d')}",
                $subscription,
                [],
                $actor
            );

            return $subscription;
        });
    }
}
