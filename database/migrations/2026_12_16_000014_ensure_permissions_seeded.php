<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        $permissions = [
            ['key' => 'dashboard.view', 'display_name' => 'View Admin Dashboard', 'module' => 'Dashboard'],
            ['key' => 'clients.view', 'display_name' => 'View Clients & Profiles', 'module' => 'Clients'],
            ['key' => 'clients.manage', 'display_name' => 'Create, Edit & Archive Clients', 'module' => 'Clients'],
            ['key' => 'requests.manage', 'display_name' => 'Manage Customer Requests', 'module' => 'Clients'],
            ['key' => 'packages.view', 'display_name' => 'View Packages', 'module' => 'Packages'],
            ['key' => 'packages.manage', 'display_name' => 'Manage Internet Packages', 'module' => 'Packages'],
            ['key' => 'subscriptions.manage', 'display_name' => 'Manage Subscriptions', 'module' => 'Subscriptions'],
            ['key' => 'invoices.view', 'display_name' => 'View Invoices & Billing', 'module' => 'Billing'],
            ['key' => 'invoices.manage', 'display_name' => 'Generate & Manage Invoices', 'module' => 'Billing'],
            ['key' => 'payments.record', 'display_name' => 'Record Payments & Receipts', 'module' => 'Billing'],
            ['key' => 'mikrotik.view', 'display_name' => 'View MikroTik Servers & Sessions', 'module' => 'MikroTik'],
            ['key' => 'mikrotik.manage', 'display_name' => 'Manage MikroTik Servers & Backups', 'module' => 'MikroTik'],
            ['key' => 'tickets.view', 'display_name' => 'View Support Tickets', 'module' => 'Support'],
            ['key' => 'tickets.manage', 'display_name' => 'Respond, Assign & Update Tickets', 'module' => 'Support'],
            ['key' => 'employees.manage', 'display_name' => 'Manage Employees, Leaves & Tasks', 'module' => 'HR'],
            ['key' => 'tasks.view', 'display_name' => 'View & Update Assigned Technical Tasks', 'module' => 'HR'],
            ['key' => 'pops.manage', 'display_name' => 'Manage POPs & Network Topology', 'module' => 'Network'],
            ['key' => 'reports.view', 'display_name' => 'View Operational & Financial Reports', 'module' => 'Reports'],
            ['key' => 'logs.view', 'display_name' => 'View Activity & Router Logs', 'module' => 'System'],
            ['key' => 'settings.manage', 'display_name' => 'Manage System Settings', 'module' => 'System'],
            ['key' => 'roles.manage', 'display_name' => 'Manage Roles & Permissions', 'module' => 'System'],
        ];

        $permModels = [];
        foreach ($permissions as $item) {
            $permModels[$item['key']] = Permission::firstOrCreate(['key' => $item['key']], $item);
        }

        $popRole = Role::where('name', 'pop_user')->first();
        if ($popRole && $popRole->permissions()->count() === 0) {
            $popPerms = collect([
                'dashboard.view', 'clients.view', 'clients.manage', 'packages.view',
                'subscriptions.manage', 'invoices.view', 'invoices.manage', 'payments.record',
                'mikrotik.view', 'tickets.view', 'tickets.manage', 'requests.manage', 'pops.manage',
            ])->map(fn ($k) => $permModels[$k]?->id)->filter()->all();
            $popRole->permissions()->syncWithoutDetaching($popPerms);
        }

        $superRole = Role::where('name', 'super_admin')->first();
        if ($superRole) {
            $allIds = collect($permModels)->pluck('id')->all();
            $superRole->permissions()->syncWithoutDetaching($allIds);
        }
    }

    public function down(): void
    {
        // Non-destructive permission seeding
    }
};
