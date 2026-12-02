<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }
        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        $packages = $query->orderBy('monthly_price')->paginate(12)->withQueryString();

        return view('packages.index', compact('packages'));
    }

    public function create(): View
    {
        return view('packages.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:packages,code'],
            'name' => ['required', 'string', 'max:120', 'unique:packages,name'],
            'download_speed_mbps' => ['required', 'integer', 'min:1', 'max:10000'],
            'upload_speed_mbps' => ['required', 'integer', 'min:1', 'max:10000'],
            'monthly_price' => ['required', 'numeric', 'min:0'],
            'installation_fee' => ['nullable', 'numeric', 'min:0'],
            'validity_days' => ['required', 'integer', 'min:1', 'max:365'],
            'mikrotik_profile' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
        $data['installation_fee'] = $data['installation_fee'] ?? 0;

        $package = Package::create($data);
        ActivityLogger::log('package.created', "Created internet package {$package->name} (৳{$package->monthly_price})", $package);

        return redirect()->route('packages.index')->with('success', "Package {$package->name} created successfully.");
    }

    public function edit(Package $package): View
    {
        return view('packages.edit', compact('package'));
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('packages', 'code')->ignore($package->id)],
            'name' => ['required', 'string', 'max:120', Rule::unique('packages', 'name')->ignore($package->id)],
            'download_speed_mbps' => ['required', 'integer', 'min:1', 'max:10000'],
            'upload_speed_mbps' => ['required', 'integer', 'min:1', 'max:10000'],
            'monthly_price' => ['required', 'numeric', 'min:0'],
            'installation_fee' => ['nullable', 'numeric', 'min:0'],
            'validity_days' => ['required', 'integer', 'min:1', 'max:365'],
            'mikrotik_profile' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
        $data['installation_fee'] = $data['installation_fee'] ?? 0;

        $package->update($data);
        ActivityLogger::log('package.updated', "Updated package {$package->name} (historical invoices preserved)", $package);

        return redirect()->route('packages.index')->with('success', "Package {$package->name} updated. Existing invoice snapshots remain unchanged.");
    }

    public function destroy(Package $package): RedirectResponse
    {
        if ($package->subscriptions()->exists() || $package->clients()->exists()) {
            $package->update(['status' => 'inactive']);
            ActivityLogger::log('package.deactivated', "Deactivated in-use package {$package->name}", $package);

            return redirect()->route('packages.index')->with('success', "Package {$package->name} is in use, so it was marked Inactive to preserve history.");
        }

        $name = $package->name;
        $package->delete();
        ActivityLogger::log('package.deleted', "Deleted package {$name}");

        return redirect()->route('packages.index')->with('success', "Package {$name} deleted.");
    }
}
