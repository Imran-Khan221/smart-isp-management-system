<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\TariffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function __construct(protected TariffService $tariffService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activePop = $user?->isPopUser() ? $user->activePop() : null;
        $activeTariff = $activePop && $activePop->tariff_name
            ? $this->tariffService->findTariff($activePop->tariff_name)
            : null;

        $query = Package::withCount(['clients', 'subscriptions']);
        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }
        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($activePop && $activeTariff && ! empty($activeTariff['items'])) {
            $allowedIds = collect($activeTariff['items'])->pluck('package_id')->filter()->map(fn ($id) => (int) $id)->all();
            $allowedNames = collect($activeTariff['items'])->pluck('package')->filter()->map(fn ($n) => trim((string) $n))->all();
            $query->where(function ($q) use ($allowedIds, $allowedNames) {
                if (! empty($allowedIds)) {
                    $q->whereIn('id', $allowedIds);
                }
                if (! empty($allowedNames)) {
                    $q->orWhereIn('name', $allowedNames);
                }
            });
        }

        $perPage = in_array((int) $request->get('per_page'), [10, 25, 50, 100]) ? (int) $request->get('per_page') : ($activePop ? 100 : 10);
        $packages = $query->orderByDesc('id')->paginate($perPage)->withQueryString();

        if ($activePop) {
            $packages->getCollection()->transform(function (Package $pkg) use ($activePop) {
                $terms = $this->tariffService->resolvePackageForPop($activePop, $pkg);
                $pkg->setAttribute('tariff_price', $terms['buying_price']);
                $pkg->setAttribute('buying_rate', $terms['buying_price']);
                $pkg->setAttribute('selling_rate', $terms['selling_price']);
                $pkg->setAttribute('tariff_validity', $terms['validity_days']);
                $pkg->setAttribute('tariff_min_days', $terms['min_activation_days']);
                $pkg->setAttribute('tariff_profile', $terms['mikrotik_profile']);
                $pkg->setAttribute('tariff_protocol', $terms['protocol']);
                $pkg->setAttribute('tariff_server', $terms['server_name'] ?: ($activePop->server?->name ?? 'Main-Core'));

                return $pkg;
            });
        }

        // Load extra UI metadata (Package Type, VAS, Client Profile Display) stored per package ID
        $metaRow = Setting::where('key', 'package_ui_metadata')->first();
        $packageMeta = $metaRow && $metaRow->value ? (json_decode($metaRow->value, true) ?: []) : [];

        return view('packages.index', compact('packages', 'packageMeta', 'activePop', 'activeTariff'));
    }

    public function create(): View
    {
        return view('packages.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:40', 'unique:packages,code'],
            'name' => ['required', 'string', 'max:120', 'unique:packages,name'],
            'download_speed_mbps' => ['required', 'integer', 'min:1', 'max:10000'],
            'upload_speed_mbps' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'monthly_price' => ['nullable', 'numeric', 'min:0'],
            'installation_fee' => ['nullable', 'numeric', 'min:0'],
            'validity_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'mikrotik_profile' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        // Auto-extract price from name like "Starter P1 (500)" if price input is empty
        $price = $request->input('monthly_price');
        if ($price === null || $price === '') {
            if (preg_match('/\((\d+(?:\.\d+)?)\)/', $validated['name'], $m)) {
                $price = (float) $m[1];
            } else {
                $price = 0;
            }
        }

        $bw = (int) $validated['download_speed_mbps'];
        $uploadBw = (int) ($validated['upload_speed_mbps'] ?? $bw);
        $code = ! empty($validated['code']) ? $validated['code'] : 'PKG-'.strtoupper(Str::random(5));

        $package = Package::create([
            'code' => $code,
            'name' => $validated['name'],
            'download_speed_mbps' => $bw,
            'upload_speed_mbps' => $uploadBw,
            'monthly_price' => (float) $price,
            'installation_fee' => (float) ($validated['installation_fee'] ?? 0),
            'validity_days' => (int) ($validated['validity_days'] ?? 30),
            'mikrotik_profile' => ! empty($validated['mikrotik_profile']) ? $validated['mikrotik_profile'] : Str::slug($validated['name']),
            'description' => ($validated['description'] ?? null) ?: "2AM-8PM- {$bw}Mbps Internet Facebook 100Mbps YouTube BDIX-100Mbps",
            'status' => $validated['status'] ?? 'active',
        ]);

        // Save extra UI metadata (Client Type / Package Type, VAS, Show on Client Profile)
        $metaRow = Setting::where('key', 'package_ui_metadata')->first();
        $meta = $metaRow && $metaRow->value ? (json_decode($metaRow->value, true) ?: []) : [];
        $meta[$package->id] = [
            'client_type' => $request->input('client_type') ?: 'Personal',
            'vas' => $request->input('vas_name') ?: '',
            'vas_assign' => $request->input('vas_assign', 'auto'),
            'show_on_profile' => $request->boolean('show_on_profile'),
        ];
        Setting::updateOrCreate(['key' => 'package_ui_metadata'], ['group' => 'configuration', 'value' => json_encode($meta)]);

        ActivityLogger::log('package.created', "Created internet package {$package->name} (৳{$package->monthly_price})", $package);

        return redirect()->route('packages.index')->with('success', "Package {$package->name} added successfully.");
    }

    public function edit(Package $package): View
    {
        return view('packages.edit', compact('package'));
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:40', Rule::unique('packages', 'code')->ignore($package->id)],
            'name' => ['required', 'string', 'max:120', Rule::unique('packages', 'name')->ignore($package->id)],
            'download_speed_mbps' => ['required', 'integer', 'min:1', 'max:10000'],
            'upload_speed_mbps' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'monthly_price' => ['nullable', 'numeric', 'min:0'],
            'installation_fee' => ['nullable', 'numeric', 'min:0'],
            'validity_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'mikrotik_profile' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $price = $request->input('monthly_price');
        if ($price === null || $price === '') {
            if (preg_match('/\((\d+(?:\.\d+)?)\)/', $validated['name'], $m)) {
                $price = (float) $m[1];
            } else {
                $price = $package->monthly_price;
            }
        }

        $bw = (int) $validated['download_speed_mbps'];
        $uploadBw = (int) ($validated['upload_speed_mbps'] ?? $bw);

        $package->update([
            'code' => $validated['code'] ?? $package->code,
            'name' => $validated['name'],
            'download_speed_mbps' => $bw,
            'upload_speed_mbps' => $uploadBw,
            'monthly_price' => (float) $price,
            'installation_fee' => array_key_exists('installation_fee', $validated) && $validated['installation_fee'] !== null
                ? (float) $validated['installation_fee']
                : $package->installation_fee,
            'validity_days' => $validated['validity_days'] ?? $package->validity_days,
            'mikrotik_profile' => array_key_exists('mikrotik_profile', $validated)
                ? ($validated['mikrotik_profile'] ?: $package->mikrotik_profile)
                : $package->mikrotik_profile,
            'status' => $validated['status'] ?? $package->status,
            'description' => array_key_exists('description', $validated)
                ? $validated['description']
                : $package->description,
        ]);

        $metaRow = Setting::where('key', 'package_ui_metadata')->first();
        $meta = $metaRow && $metaRow->value ? (json_decode($metaRow->value, true) ?: []) : [];
        $meta[$package->id] = [
            'client_type' => $request->input('client_type') ?: 'Personal',
            'vas' => $request->input('vas_name') ?: '',
            'vas_assign' => $request->input('vas_assign', 'auto'),
            'show_on_profile' => $request->boolean('show_on_profile'),
        ];
        Setting::updateOrCreate(['key' => 'package_ui_metadata'], ['group' => 'configuration', 'value' => json_encode($meta)]);

        ActivityLogger::log('package.updated', "Updated package {$package->name}", $package);

        return redirect()->route('packages.index')->with('success', "Package {$package->name} updated successfully.");
    }

    public function updateSellingRate(Request $request, Package $package): RedirectResponse
    {
        $user = $request->user();
        $activePop = $user?->isPopUser() ? $user->activePop() : null;
        abort_if(! $activePop, 403, 'Only POP operators can set POP package selling rates here.');

        $data = $request->validate([
            'selling_rate' => ['required', 'numeric', 'min:0'],
        ]);

        $this->tariffService->saveSellingRateForPop($activePop, $package, (float) $data['selling_rate']);
        ActivityLogger::log('package.selling_rate_updated', "POP {$activePop->name} set selling rate of {$package->name} to ৳{$data['selling_rate']}", $package);

        return redirect()->route('packages.index')->with('success', "Updated selling rate for {$package->name} to ৳".number_format((float) $data['selling_rate'], 0).'.');
    }

    public function destroy(Package $package): RedirectResponse
    {
        if ($package->subscriptions()->exists() or $package->clients()->exists()) {
            $package->update(['status' => 'inactive']);
            ActivityLogger::log('package.deactivated', "Deactivated in-use package {$package->name}", $package);

            return redirect()->route('packages.index')->with('success', "Package {$package->name} is in use, so it was marked Inactive.");
        }

        $name = $package->name;
        $package->delete();
        ActivityLogger::log('package.deleted', "Deleted package {$name}");

        return redirect()->route('packages.index')->with('success', "Package {$name} deleted.");
    }
}
