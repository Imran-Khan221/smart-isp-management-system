<?php

namespace App\Services;

use App\Models\Package;
use App\Models\Pop;
use App\Models\Setting;
use Illuminate\Support\Collection;

class TariffService
{
    public function getTariffs(): array
    {
        $row = Setting::where('key', 'pop_tariffs_list')->first();
        if ($row && $row->value) {
            $decoded = json_decode($row->value, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    public function saveTariffs(array $tariffs): void
    {
        Setting::updateOrCreate(
            ['key' => 'pop_tariffs_list'],
            ['group' => 'pop', 'value' => json_encode(array_values($tariffs))]
        );
    }

    public function findTariff(?string $tariffName): ?array
    {
        if (! $tariffName) {
            return null;
        }

        $needle = strtolower(trim($tariffName));
        foreach ($this->getTariffs() as $tariff) {
            if (strtolower(trim((string) ($tariff['name'] ?? ''))) === $needle) {
                return $tariff;
            }
        }

        return null;
    }

    /**
     * Resolve effective package pricing, validity, protocol, and MikroTik profile for a POP's assigned tariff.
     *
     * @return array{allowed: bool, price: float, validity_days: int, mikrotik_profile: string, protocol: string, tariff_name: ?string}
     */
    public function resolvePackageForPop(?Pop $pop, Package $package): array
    {
        $base = [
            'allowed' => true,
            'price' => (float) $package->monthly_price,
            'validity_days' => (int) ($package->validity_days ?: 30),
            'mikrotik_profile' => (string) ($package->mikrotik_profile ?: $package->name),
            'protocol' => 'PPPoE',
            'tariff_name' => $pop?->tariff_name,
        ];

        if (! $pop || empty($pop->tariff_name)) {
            return $base;
        }

        $tariff = $this->findTariff($pop->tariff_name);
        if (! $tariff || empty($tariff['items']) || ! is_array($tariff['items'])) {
            return $base;
        }

        foreach ($tariff['items'] as $item) {
            $itemPkgId = $item['package_id'] ?? null;
            $itemPkgName = strtolower(trim((string) ($item['package'] ?? '')));

            $matchesId = $itemPkgId !== null && (int) $itemPkgId === (int) $package->id;
            $matchesName = $itemPkgName !== '' && $itemPkgName === strtolower(trim((string) $package->name));

            if ($matchesId || $matchesName) {
                return [
                    'allowed' => true,
                    'price' => isset($item['rate']) && is_numeric($item['rate']) ? (float) $item['rate'] : $base['price'],
                    'validity_days' => ! empty($item['validity']) ? (int) $item['validity'] : $base['validity_days'],
                    'mikrotik_profile' => ! empty($item['profile']) ? (string) $item['profile'] : $base['mikrotik_profile'],
                    'protocol' => ! empty($item['protocol']) ? (string) $item['protocol'] : 'PPPoE',
                    'tariff_name' => $tariff['name'] ?? $pop->tariff_name,
                ];
            }
        }

        // Tariff exists with explicit package items, and this package is not included
        $base['allowed'] = false;

        return $base;
    }

    /**
     * Return active packages filtered and priced according to the POP's assigned tariff.
     */
    public function getPackagesForPop(?Pop $pop): Collection
    {
        $packages = Package::where('status', 'active')->orderBy('monthly_price')->get();

        return $packages->map(function (Package $package) use ($pop) {
            $terms = $this->resolvePackageForPop($pop, $package);
            $package->setAttribute('effective_price', $terms['price']);
            $package->setAttribute('effective_validity_days', $terms['validity_days']);
            $package->setAttribute('effective_mikrotik_profile', $terms['mikrotik_profile']);
            $package->setAttribute('effective_protocol', $terms['protocol']);
            $package->setAttribute('tariff_included', $terms['allowed']);

            return $package;
        })->filter(fn (Package $pkg) => (bool) $pkg->getAttribute('tariff_included'))->values();
    }

    /**
     * @return array{commission_percent: float, pop_share: float, admin_share: float}
     */
    public function calculateCommissionSplit(?Pop $pop, float $amount): array
    {
        $percent = $pop ? $pop->effectiveCommissionPercent() : 0.0;
        $popShare = round($amount * ($percent / 100), 2);
        $adminShare = round($amount - $popShare, 2);

        return [
            'commission_percent' => $percent,
            'pop_share' => $popShare,
            'admin_share' => $adminShare,
        ];
    }
}
