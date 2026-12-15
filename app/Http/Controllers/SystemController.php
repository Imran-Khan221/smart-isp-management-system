<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\SystemNotification;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemController extends Controller
{
    public function roles(): View
    {
        $roles = Role::with('permissions')->withCount('users')->orderBy('id')->get();
        $permissionsByModule = Permission::orderBy('module')->orderBy('id')->get()->groupBy('module');

        return view('system.roles', compact('roles', 'permissionsByModule'));
    }

    public function updateRolePermissions(Request $request, Role $role): RedirectResponse
    {
        if ($role->name === 'super_admin' or $role->name === 'customer') {
            return back()->with('error', 'Super Admin and Customer base permissions are locked by system policy.');
        }

        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);
        ActivityLogger::log('role.permissions_updated', "Updated permissions for role {$role->display_name}", $role);

        return back()->with('success', "Permissions updated for {$role->display_name}.");
    }

    public function activityLogs(Request $request): View
    {
        $query = ActivityLog::with('user');
        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }
        $logs = $query->latest()->paginate(25)->withQueryString();

        return view('system.logs', compact('logs'));
    }

    public function settings(Request $request): View
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;

        $activeTab = $request->string('tab')->toString() ?: ($isPopUser ? 'zone' : 'general');
        if ($isPopUser && $activeTab === 'general') {
            $activeTab = 'zone';
        }
        $settings = Setting::orderBy('group')->orderBy('key')->get()->groupBy('group');

        $defaults = [
            'zone' => [
                ['name' => 'DARUSALAM', 'code' => 'DRS', 'status' => 'Active'],
                ['name' => 'MIRPUR-1', 'code' => 'MP1', 'status' => 'Active'],
                ['name' => 'KALLYANPUR', 'code' => 'KLP', 'status' => 'Active'],
            ],
            'sub-zone' => [
                ['name' => 'Section-1 Block-A', 'code' => 'MIRPUR-1', 'status' => 'Active'],
                ['name' => 'Uttar Bishil', 'code' => 'MIRPUR-1', 'status' => 'Active'],
                ['name' => 'Notun Bazar', 'code' => 'KALLYANPUR', 'status' => 'Active'],
            ],
            'box' => [
                ['name' => 'TJ-Box-01', 'code' => 'TJ-01', 'status' => 'Active'],
                ['name' => 'TJ-Box-02', 'code' => 'TJ-02', 'status' => 'Active'],
                ['name' => 'TJ-Box-03', 'code' => 'TJ-03', 'status' => 'Active'],
                ['name' => 'Splitter-Box-02', 'code' => 'SPL-02', 'status' => 'Active'],
            ],
            'department' => [
                ['name' => 'Technical & NOC', 'code' => 'TECH', 'status' => 'Active'],
                ['name' => 'Billing & Accounts', 'code' => 'BILL', 'status' => 'Active'],
                ['name' => 'Customer Support', 'code' => 'SUP', 'status' => 'Active'],
            ],
            'designation' => [
                ['name' => 'Line Technician', 'code' => 'TECH', 'status' => 'Active'],
                ['name' => 'Senior Network Engineer', 'code' => 'ENG', 'status' => 'Active'],
                ['name' => 'Billing Collector', 'code' => 'COL', 'status' => 'Active'],
            ],
            'device' => [
                ['name' => 'EPON / GPON ONU', 'code' => 'ONU', 'status' => 'Active'],
                ['name' => 'WiFi Router', 'code' => 'RTR', 'status' => 'Active'],
                ['name' => 'Media Converter (MC)', 'code' => 'MC', 'status' => 'Active'],
            ],
            'connection-type' => [
                ['name' => 'Optical Fiber (FTTH)', 'code' => 'FTTH', 'status' => 'Active'],
                ['name' => 'CAT-5 / CAT-6 UTP Cable', 'code' => 'UTP', 'status' => 'Active'],
                ['name' => 'Wireless Radio / Point-to-Point', 'code' => 'P2P', 'status' => 'Active'],
            ],
            'client-type' => [
                ['name' => 'Home User', 'code' => 'HOME', 'status' => 'Active'],
                ['name' => 'Corporate / SME', 'code' => 'CORP', 'status' => 'Active'],
                ['name' => 'SOHO / Freelancer', 'code' => 'SOHO', 'status' => 'Active'],
                ['name' => 'VIP / Complimentary', 'code' => 'VIP', 'status' => 'Active'],
            ],
            'protocol-type' => [
                ['name' => 'PPPoE', 'code' => 'PPPOE', 'status' => 'Active'],
                ['name' => 'Static IP', 'code' => 'STATIC', 'status' => 'Active'],
                ['name' => 'Hotspot', 'code' => 'HOTSPOT', 'status' => 'Active'],
                ['name' => 'DHCP Lease', 'code' => 'DHCP', 'status' => 'Active'],
            ],
            'billing-status' => [
                ['name' => 'Active (Paid)', 'code' => 'ACTIVE', 'status' => 'Active'],
                ['name' => 'Due / Unpaid', 'code' => 'DUE', 'status' => 'Active'],
                ['name' => 'Partial Paid', 'code' => 'PARTIAL', 'status' => 'Active'],
                ['name' => 'Suspended / Disabled', 'code' => 'SUSPENDED', 'status' => 'Active'],
                ['name' => 'Left / Disconnected', 'code' => 'LEFT', 'status' => 'Active'],
            ],
            'district' => [
                ['name' => 'Dhaka', 'code' => 'DHK', 'status' => 'Active'],
                ['name' => 'Gazipur', 'code' => 'GZP', 'status' => 'Active'],
                ['name' => 'Narayanganj', 'code' => 'NRG', 'status' => 'Active'],
                ['name' => 'Chattogram', 'code' => 'CTG', 'status' => 'Active'],
            ],
            'upazila' => [
                ['name' => 'Mirpur', 'code' => 'Dhaka', 'status' => 'Active'],
                ['name' => 'Uttara', 'code' => 'Dhaka', 'status' => 'Active'],
                ['name' => 'Dhanmondi', 'code' => 'Dhaka', 'status' => 'Active'],
                ['name' => 'Mohammadpur', 'code' => 'Dhaka', 'status' => 'Active'],
                ['name' => 'Savar', 'code' => 'Dhaka', 'status' => 'Active'],
            ],
        ];

        $tabItems = [];
        if (isset($defaults[$activeTab])) {
            $settingKey = ($isPopUser && $activePop)
                ? "config_list_pop_{$activePop->id}_{$activeTab}"
                : 'config_list_'.$activeTab;
            $row = Setting::where('key', $settingKey)->first();
            if (! $row && $isPopUser) {
                $row = Setting::where('key', 'config_list_'.$activeTab)->first();
            }
            if ($row and $row->value) {
                $decoded = json_decode($row->value, true);
                $tabItems = is_array($decoded) ? $decoded : $defaults[$activeTab];
            } else {
                $tabItems = $defaults[$activeTab];
            }
        }

        return view('system.settings', compact('settings', 'activeTab', 'tabItems'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;

        // Add or delete lookup items for Configuration tabs (Connection Type, District, Upazila, etc.)
        if ($request->has('config_tab')) {
            $tab = $request->string('config_tab')->toString();
            $settingKey = ($isPopUser && $activePop)
                ? "config_list_pop_{$activePop->id}_{$tab}"
                : 'config_list_'.$tab;
            $existingRow = Setting::where('key', $settingKey)->first();
            $items = $existingRow ? (json_decode($existingRow->value, true) ?: []) : [];

            if (empty($items) and $request->has('seed_defaults')) {
                $items = json_decode($request->input('seed_defaults'), true) ?: [];
            }

            if ($request->input('list_action') === 'add') {
                $name = trim((string) $request->input('item_name'));
                $code = trim((string) $request->input('item_code')) ?: strtoupper(substr($name, 0, 5));
                if ($name !== '') {
                    $items[] = [
                        'name' => $name,
                        'code' => $code,
                        'status' => $request->input('item_status', 'Active'),
                    ];
                }
            } elseif ($request->input('list_action') === 'delete') {
                $delIndex = (int) $request->input('delete_index');
                if (isset($items[$delIndex])) {
                    array_splice($items, $delIndex, 1);
                }
            }

            Setting::updateOrCreate(
                ['key' => $settingKey],
                ['group' => 'configuration', 'value' => json_encode(array_values($items))]
            );

            return back()->with('success', 'Configuration list updated successfully.');
        }

        abort_if($isPopUser, 403, 'Only Admin can modify global system settings.');

        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($data['settings'] as $key => $value) {
            Setting::where('key', $key)->update(['value' => $value ?? '']);
        }

        ActivityLogger::log('settings.updated', 'Updated system configuration settings');

        return back()->with('success', 'System settings saved successfully.');
    }

    public function notifications(Request $request): View
    {
        $notifications = SystemNotification::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(20);

        return view('system.notifications', compact('notifications'));
    }

    public function markNotificationRead(Request $request, SystemNotification $notification): RedirectResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }

        $notification->update(['read_at' => now()]);

        return $notification->link ? redirect($notification->link) : back();
    }

    public function markAllNotificationsRead(Request $request): RedirectResponse
    {
        SystemNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
