<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Package;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function __construct(protected ?TariffService $tariffService = null)
    {
        $this->tariffService ??= app(TariffService::class);
    }

    public function assignSubscription(Client $client, Package $package, array $data, ?User $actor = null): Subscription
    {
        return DB::transaction(function () use ($client, $package, $data, $actor) {
            $pop = $client->pop;
            $tariffTerms = $this->tariffService->resolvePackageForPop($pop, $package);

            // Mark any existing active subscription as superseded if upgrading/downgrading/replacing
            $existingActive = $client->subscriptions()->where('status', 'active')->first();
            if ($existingActive) {
                $newStatus = 'cancelled';
                $targetPrice = (float) ($data['agreed_price'] ?? $tariffTerms['price']);
                if ($targetPrice > (float) $existingActive->agreed_price) {
                    $newStatus = 'upgraded';
                } elseif ($targetPrice < (float) $existingActive->agreed_price) {
                    $newStatus = 'downgraded';
                }
                $existingActive->update(['status' => $newStatus]);
            }

            $startDate = Carbon::parse($data['start_date'] ?? now());
            $cycle = $data['billing_cycle'] ?? 'monthly';
            $customDays = ! empty($data['expiry_date'])
                ? max(1, $startDate->diffInDays(Carbon::parse($data['expiry_date'])))
                : null;
            if ($customDays !== null) {
                $tariffTerms = $this->tariffService->resolvePackageForPop($pop, $package, $customDays);
            }

            $days = match ($cycle) {
                'quarterly' => 90,
                'yearly' => 365,
                default => $tariffTerms['validity_days'] ?: ($package->validity_days ?: 30),
            };
            $expiryDate = ! empty($data['expiry_date'])
                ? Carbon::parse($data['expiry_date'])
                : $startDate->copy()->addDays($days);

            $agreedPrice = array_key_exists('agreed_price', $data) && $data['agreed_price'] !== null && $data['agreed_price'] !== ''
                ? (float) $data['agreed_price']
                : (float) $tariffTerms['selling_price'];

            $buyingCost = (float) ($tariffTerms['buying_price'] ?? $agreedPrice);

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
                "Assigned package {$package->name} to {$client->customer_id} (Selling: ৳{$agreedPrice} / Tariff Buying: ৳{$buyingCost})",
                $subscription,
                [],
                $actor
            );

            // Prepaid POP wallet deducts ONLY the Tariff BuyingRate fixed by Admin when this user activates a package
            if ($pop && $actor?->isPopUser() && $pop->pop_type === 'Prepaid' && $pop->fund_start && $buyingCost > 0) {
                $this->deductPrepaidPopWallet($pop, $package, $client, $buyingCost, 'SUB-'.$subscription->id, ! empty($tariffTerms['uses_tariff']), $actor);
            }

            return $subscription;
        });
    }

    public function renewSubscription(Subscription $subscription, ?User $actor = null): Subscription
    {
        return DB::transaction(function () use ($subscription, $actor) {
            $package = $subscription->package;
            $client = $subscription->client;
            $pop = $client?->pop;
            $tariffTerms = ($package && $pop) ? $this->tariffService->resolvePackageForPop($pop, $package) : null;

            $baseDate = $subscription->expiry_date->isFuture() ? $subscription->expiry_date : now();
            $days = match ($subscription->billing_cycle) {
                'quarterly' => 90,
                'yearly' => 365,
                default => $tariffTerms['validity_days'] ?? ($package?->validity_days ?: 30),
            };

            $agreedPrice = $tariffTerms ? (float) $tariffTerms['selling_price'] : (float) $subscription->agreed_price;
            $buyingCost = $tariffTerms ? (float) $tariffTerms['buying_price'] : $agreedPrice;

            $subscription->update([
                'expiry_date' => Carbon::parse($baseDate)->addDays($days)->toDateString(),
                'agreed_price' => $agreedPrice,
                'status' => 'active',
            ]);

            $client?->update(['status' => 'active', 'monthly_fee' => $agreedPrice]);

            if ($pop && $package && $client && $actor?->isPopUser() && $pop->pop_type === 'Prepaid' && $pop->fund_start && $buyingCost > 0) {
                $this->deductPrepaidPopWallet($pop, $package, $client, $buyingCost, 'RNW-'.$subscription->id, ! empty($tariffTerms['uses_tariff']), $actor);
            }

            ActivityLogger::log(
                'subscription.renewed',
                "Renewed subscription #{$subscription->id} for {$client?->customer_id} until {$subscription->expiry_date->format('Y-m-d')}",
                $subscription,
                [],
                $actor
            );

            return $subscription;
        });
    }

    /**
     * Deduct Prepaid POP wallet balance using the assigned Tariff rate (or legacy percentage fallback).
     */
    public function deductPrepaidPopWallet(
        \App\Models\Pop $pop,
        Package $package,
        Client $client,
        float $agreedPrice,
        string $invoiceRef,
        bool $usesTariff,
        User $actor
    ): void {
        $deduction = $usesTariff
            ? round($agreedPrice, 2)
            : $this->tariffService->calculateCommissionSplit($pop, $agreedPrice)['admin_share'];

        if ($deduction <= 0) {
            return;
        }

        $pop->decrement('wallet_balance', $deduction);
        $row = Setting::where('key', 'pop_funding_history')->first();
        $funds = $row && $row->value ? (json_decode($row->value, true) ?: []) : [];
        array_unshift($funds, [
            'pop_id' => $pop->id,
            'reseller_name' => $pop->name,
            'invoice_no' => $invoiceRef,
            'fund_amount' => -$deduction,
            'payment' => $agreedPrice,
            'tariff_name' => $pop->tariff_name,
            'commission_percent' => $usesTariff ? 0 : $pop->effectiveCommissionPercent(),
            'pop_share' => 0,
            'funding_date' => now()->format('d/m/Y'),
            'given_by' => $actor->username,
            'received_by' => "Package: {$package->name} ({$client->customer_id})".($pop->tariff_name ? " [Tariff: {$pop->tariff_name}]" : ''),
        ]);
        Setting::updateOrCreate(['key' => 'pop_funding_history'], ['group' => 'pop', 'value' => json_encode($funds)]);
    }
}
