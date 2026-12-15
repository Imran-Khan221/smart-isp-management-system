<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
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
            $permModels[$item['key']] = Permission::updateOrCreate(
                ['key' => $item['key']],
                $item
            );
        }

        $roles = [
            'super_admin' => [
                'display_name' => 'Super Admin',
                'description' => 'Full unrestricted access to all Smart ISP modules, roles, and settings.',
                'permissions' => array_keys($permModels),
            ],
            'admin' => [
                'display_name' => 'Admin',
                'description' => 'Manage customers, packages, subscriptions, billing, support, employees, and reports.',
                'permissions' => [
                    'dashboard.view', 'clients.view', 'clients.manage', 'requests.manage',
                    'packages.view', 'packages.manage', 'subscriptions.manage',
                    'invoices.view', 'invoices.manage', 'payments.record',
                    'mikrotik.view', 'mikrotik.manage', 'tickets.view', 'tickets.manage',
                    'employees.manage', 'pops.manage', 'reports.view', 'logs.view', 'settings.manage',
                ],
            ],
            'accountant' => [
                'display_name' => 'Accountant',
                'description' => 'Manage invoices, payment collection, receipts, and financial reports.',
                'permissions' => [
                    'dashboard.view', 'clients.view', 'packages.view',
                    'invoices.view', 'invoices.manage', 'payments.record', 'reports.view',
                ],
            ],
            'support_staff' => [
                'display_name' => 'Support Staff',
                'description' => 'Manage customer support tickets, complaints, and customer requests.',
                'permissions' => [
                    'dashboard.view', 'clients.view', 'requests.manage',
                    'tickets.view', 'tickets.manage',
                ],
            ],
            'technician' => [
                'display_name' => 'Technician',
                'description' => 'Handle assigned technical tickets, PPPoE/MikroTik operations, POPs, and technical tasks.',
                'permissions' => [
                    'dashboard.view', 'clients.view', 'mikrotik.view', 'mikrotik.manage',
                    'tickets.view', 'tickets.manage', 'pops.manage', 'tasks.view',
                ],
            ],
            'pop_user' => [
                'display_name' => 'POP User',
                'description' => 'POP / Reseller operator scoped to assigned POP and configured POP permissions.',
                'permissions' => ['dashboard.view'],
            ],
            'customer' => [
                'display_name' => 'Customer',
                'description' => 'Access personal customer portal for package, invoices, payments, and support tickets.',
                'permissions' => [],
            ],
        ];

        foreach ($roles as $name => $config) {
            $role = Role::updateOrCreate(
                ['name' => $name],
                ['display_name' => $config['display_name'], 'description' => $config['description']]
            );
            $ids = collect($config['permissions'])->map(fn ($key) => $permModels[$key]->id)->all();
            $role->permissions()->sync($ids);
        }
    }
}
