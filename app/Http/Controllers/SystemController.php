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
        if ($role->name === 'super_admin' || $role->name === 'customer') {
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

    public function settings(): View
    {
        $settings = Setting::orderBy('group')->orderBy('key')->get()->groupBy('group');

        return view('system.settings', compact('settings'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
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
