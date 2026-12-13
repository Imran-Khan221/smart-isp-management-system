<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Setting;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(Request $request): View
    {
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

        $perPage = in_array((int) $request->get('per_page'), [10, 25, 50, 100]) ? (int) $request->get('per_page') : 10;
        $packages = $query->orderByDesc('id')->paginate($perPage)->withQueryString();

        // Load extra UI metadata (Package Type, VAS, Client Profile Display) stored per package ID
        $metaRow = Setting::where('key', 'package_ui_metadata')->first();
        $packageMeta = $metaRow && $metaRow->value ? (json_decode($metaRow->value, true) ?: []) : [];

        return view('packages.index', compact('packages', 'packageMeta'));
    }

    public function create(): View
    {
        return view('packages.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:packages,name'],
            'download_speed_mbps' => ['required', 'integer', 'min:1', 'max:10000'],
            'monthly_price' => ['nullable', 'numeric', 'min:0'],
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
        $code = 'PKG-'.strtoupper(Str::random(5));

        $package = Package::create([
            'code' => $code,
            'name' => $validated['name'],
            'download_speed_mbps' => $bw,
            'upload_speed_mbps' => $bw,
            'monthly_price' => (float) $price,
            'installation_fee' => 0,
            'validity_days' => 30,
            'mikrotik_profile' => Str::slug($validated['name']),
            'description' => $validated['description'] ?: "2AM-8PM- {$bw}Mbps Internet Facebook 100Mbps YouTube BDIX-100Mbps",
            'status' => 'active',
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
            'name' => ['required', 'string', 'max:120', Rule::unique('packages', 'name')->ignore($package->id)],
            'download_speed_mbps' => ['required', 'integer', 'min:1', 'max:10000'],
            'monthly_price' => ['nullable', 'numeric', 'min:0'],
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

        $package->update([
            'name' => $validated['name'],
            'download_speed_mbps' => $bw,
            'upload_speed_mbps' => $bw,
            'monthly_price' => (float) $price,
            'description' => $validated['description'],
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
