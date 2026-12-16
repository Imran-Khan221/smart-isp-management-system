<?php

namespace App\Support;

use App\Models\Role;
use Illuminate\Http\Request;

class RoleModuleCatalog
{
    /**
     * Sub-permission modals matching screenshots 4, 7, 8, 9, 10, 11, 12, 15.
     *
     * @return array<string, array{title: string, items: array<int, string>}>
     */
    public static function subPermissionModals(): array
    {
        return [
            'dashboard_cards' => [
                'title' => 'All Permissions of DashBoard',
                'items' => [
                    'EMPLOYEE SALARY SHEET',
                    'TOTAL CLIENT',
                    'RUNNING CLIENTS',
                    'INACTIVE CLIENTS',
                    'WAIVER CLIENTS',
                    'NEW CLIENT',
                    'RENEWED CLIENTS',
                    'DEACTIVATED CLIENTS',
                    'LEFT CLIENTS',
                    'BILLING CLIENTS',
                    'PAID CLIENTS',
                    'PARTIALLY PAID',
                    'UNPAID CLIENTS',
                    'ONLINE CLIENTS',
                    'BLOCKED CLIENTS',
                    'BILL DATE EXPIRE',
                    'UNPAID EXTENSION',
                    'TOTAL POPS',
                    'TOTAL POP CLIENT',
                    'ENABLED POP CLIENTS',
                    'DISABLED POP CLIENTS',
                    'ZONE WISE PROBLEM OCCURRENCE',
                    'SUB-ZONE WISE PROBLEM OCCURRENCE',
                    'PENDING TICKETS',
                    'PROCESSING TICKETS',
                    'PENDING TASK',
                    'PROCESSING TASK',
                    'MONTHLY PROBLEM OCCURRENCE',
                    'MOST PROBLEM SOLVER (QUANTITY)',
                    'MONTHLY NEW CLIENT',
                    'COMPANY PERFORMANCE (ACTIVE CLIENT)',
                    'TOP 20 UNPAID CLIENT',
                    'MONTHLY BILL',
                    'COLLECTED BILL',
                    'DISCOUNT',
                    'TOTAL DUE',
                    'PAID SALARY',
                    'CASH ON HAND',
                ],
            ],
            'new_request' => [
                'title' => 'All Permissions of New Request',
                'items' => [
                    'NEW CLIENT REQUEST TABLE',
                    'ADD CONNECTION SET UP BY',
                    'EDIT CUSTOMER ADD REQUEST PROFILE',
                    'DELETE CUSTOMER ADD REQUEST',
                    'CONNECTION CHARGE ADD OR UPDATE',
                    'PHYSICAL CONNECTIVITY CHECK',
                    'CUSTOMER NEW REQUEST ADD/UPDATE',
                ],
            ],
            'add_new' => [
                'title' => 'All Permissions of Add New',
                'items' => [
                    'ADD NEW CUSTOMER',
                ],
            ],
            'client_list' => [
                'title' => 'All Permissions of Client List',
                'items' => [
                    'CUSTOMER TABLE',
                    'SYNC CLIENTS & SERVERS',
                    'BIND ALL PPPOE MAC ADDRESS',
                    'EXCEL DOWNLOAD',
                    'PDF DOWNLOAD',
                    'UNBIND ALL PPPOE MAC ADDRESS',
                    'CUSTOMER BULK PROFILE CHANGE',
                    'BULK PACKAGE CHANGE',
                ],
            ],
            'left_client' => [
                'title' => 'All Permissions of Left Client',
                'items' => [
                    'LEFT CLIENT TABLE',
                ],
            ],
            'portal_manage' => [
                'title' => 'All Permissions of Portal Manage',
                'items' => [
                    'REGISTERED CUSTOMER TABLE',
                    'GENERATE PDF',
                    'GENERATE CSV',
                    'PORTAL MENUS MANAGE',
                ],
            ],
            'billing_list' => [
                'title' => 'All Permissions of Billing List',
                'items' => [
                    'DATA TABLE',
                    'BILLING LIST EXCEL DOWNLOAD',
                    'BILLING LIST PDF DOWNLOAD',
                    'EXPIRY DATE SET/UPDATE',
                    'DOWNLOAD INVOICE',
                    'BULK SMS',
                    'CUSTOMER BILL RECEIVE',
                    'MONEY RECEIPT',
                    'SYNC CLIENTS & SERVERS',
                    'BULK EMAIL',
                    'BULK REMOVE FROM VIP CLIENT',
                    'BULK UPDATE TO VIP CLIENT',
                    'THANA CHANGE',
                    'DISTRICT CHANGE',
                    'BULK ZONE CHANGE',
                    'ADD BULK CLIENT EFFECTIVE DATES',
                ],
            ],
            'common' => [
                'title' => 'All Permissions of Common Permissions',
                'items' => [
                    'CHANGE CONTACT & PERSONAL REMARKS INFO',
                    'CHANGE MIKROTIK STATUS',
                    'CUSTOMER ASSIGN TO EMPLOYEES',
                    'CLIENT INFO PASS TO MIKROTIK',
                    'CUSTOMER DETAILS',
                    'CUSTOMER EDIT',
                    'REGISTER NEW CLIENT',
                    'STATUS CHANGE SCHEDULER',
                    'PACKAGE CHANGE SCHEDULER',
                    'ENABLE SELECTED CLIENTS',
                    'DISABLE SELECTED CLIENTS',
                    'GENERATED INVOICE EDIT',
                    'PASSWORD REGENERATE',
                    'CLIENT DELETE',
                    'BULK STATUS CHANGE',
                    'ALLOW DISCOUNT EDIT (RECEIVE BILL)',
                ],
            ],
        ];
    }

    /**
     * Full tree of all modules & sub-modules in Smart ISP matching the screenshots.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function sections(): array
    {
        return [
            [
                'key' => 'dashboard',
                'label' => 'DASHBOARD (EMPLOYEE)',
                'modal' => 'dashboard_cards',
                'modal_btn' => 'Click to Assign Dashboard Card Permissions?',
                'read_perm' => 'dashboard.view',
                'write_perm' => 'dashboard.view',
                'full_perm' => 'dashboard.view',
                'children' => [],
            ],
            [
                'key' => 'configuration',
                'label' => 'CONFIGURATION',
                'children' => [
                    ['key' => 'cfg_zone', 'label' => 'ZONE', 'mode' => 'levels', 'read_perm' => 'pops.manage', 'write_perm' => 'pops.manage', 'full_perm' => 'pops.manage'],
                    ['key' => 'cfg_sub_zone', 'label' => 'SUB ZONE', 'mode' => 'levels', 'read_perm' => 'pops.manage', 'write_perm' => 'pops.manage', 'full_perm' => 'pops.manage'],
                    ['key' => 'cfg_box', 'label' => 'BOX', 'mode' => 'levels', 'read_perm' => 'settings.manage', 'write_perm' => 'settings.manage', 'full_perm' => 'settings.manage'],
                    ['key' => 'cfg_connection_type', 'label' => 'CONNECTION TYPE', 'mode' => 'levels', 'read_perm' => 'settings.manage', 'write_perm' => 'settings.manage', 'full_perm' => 'settings.manage'],
                    ['key' => 'cfg_client_type', 'label' => 'CLIENT TYPE', 'mode' => 'levels', 'read_perm' => 'settings.manage', 'write_perm' => 'settings.manage', 'full_perm' => 'settings.manage'],
                    ['key' => 'cfg_protocol_type', 'label' => 'PROTOCOL TYPE', 'mode' => 'levels', 'read_perm' => 'settings.manage', 'write_perm' => 'settings.manage', 'full_perm' => 'settings.manage'],
                    ['key' => 'cfg_billing_status', 'label' => 'BILLING STATUS', 'mode' => 'levels', 'read_perm' => 'settings.manage', 'write_perm' => 'settings.manage', 'full_perm' => 'settings.manage'],
                    ['key' => 'cfg_package', 'label' => 'PACKAGE', 'mode' => 'levels', 'read_perm' => 'packages.view', 'write_perm' => 'packages.manage', 'full_perm' => 'packages.manage'],
                    ['key' => 'cfg_district', 'label' => 'DISTRICT', 'mode' => 'levels', 'read_perm' => 'settings.manage', 'write_perm' => 'settings.manage', 'full_perm' => 'settings.manage'],
                    ['key' => 'cfg_upazila', 'label' => 'UPAZILA', 'mode' => 'levels', 'read_perm' => 'settings.manage', 'write_perm' => 'settings.manage', 'full_perm' => 'settings.manage'],
                    ['key' => 'cfg_department', 'label' => 'DEPARTMENT', 'mode' => 'levels', 'read_perm' => 'settings.manage', 'write_perm' => 'settings.manage', 'full_perm' => 'settings.manage'],
                    ['key' => 'cfg_designation', 'label' => 'DESIGNATION', 'mode' => 'levels', 'read_perm' => 'settings.manage', 'write_perm' => 'settings.manage', 'full_perm' => 'settings.manage'],
                    ['key' => 'cfg_device', 'label' => 'DEVICE', 'mode' => 'levels', 'read_perm' => 'settings.manage', 'write_perm' => 'settings.manage', 'full_perm' => 'settings.manage'],
                ],
            ],
            [
                'key' => 'client',
                'label' => 'CLIENT',
                'children' => [
                    ['key' => 'client_new_request', 'label' => 'NEW REQUEST', 'mode' => 'modal', 'modal' => 'new_request', 'modal_btn' => 'Click to Assign Module Permissions?', 'read_perm' => 'requests.manage', 'write_perm' => 'requests.manage', 'full_perm' => 'requests.manage'],
                    ['key' => 'client_add_new', 'label' => 'ADD NEW', 'mode' => 'modal', 'modal' => 'add_new', 'modal_btn' => 'Click to Assign Module Permissions?', 'read_perm' => 'clients.manage', 'write_perm' => 'clients.manage', 'full_perm' => 'clients.manage'],
                    ['key' => 'client_list', 'label' => 'CLIENT LIST', 'mode' => 'modal', 'modal' => 'client_list', 'modal_btn' => 'Click to Assign Module Permissions?', 'read_perm' => 'clients.view', 'write_perm' => 'clients.manage', 'full_perm' => 'clients.manage'],
                    ['key' => 'client_left', 'label' => 'LEFT CLIENT', 'mode' => 'modal', 'modal' => 'left_client', 'modal_btn' => 'Click to Assign Module Permissions?', 'read_perm' => 'clients.view', 'write_perm' => 'clients.view', 'full_perm' => 'clients.view'],
                    ['key' => 'client_scheduler', 'label' => 'SCHEDULER', 'mode' => 'levels', 'read_perm' => 'subscriptions.manage', 'write_perm' => 'subscriptions.manage', 'full_perm' => 'subscriptions.manage'],
                    ['key' => 'client_change_request', 'label' => 'CHANGE REQUEST', 'mode' => 'levels', 'read_perm' => 'requests.manage', 'write_perm' => 'requests.manage', 'full_perm' => 'requests.manage'],
                    ['key' => 'client_portal_manage', 'label' => 'PORTAL MANAGE', 'mode' => 'modal', 'modal' => 'portal_manage', 'modal_btn' => 'Click to Assign Module Permissions?', 'read_perm' => 'roles.manage', 'write_perm' => 'roles.manage', 'full_perm' => 'roles.manage'],
                    ['key' => 'client_edit', 'label' => 'CUSTOMER EDIT', 'mode' => 'levels', 'read_perm' => 'clients.manage', 'write_perm' => 'clients.manage', 'full_perm' => 'clients.manage'],
                    ['key' => 'client_details', 'label' => 'CUSTOMER DETAILS', 'mode' => 'levels', 'read_perm' => 'clients.view', 'write_perm' => 'clients.view', 'full_perm' => 'clients.view'],
                ],
            ],
            [
                'key' => 'billing',
                'label' => 'BILLING',
                'children' => [
                    ['key' => 'billing_list', 'label' => 'BILLING LIST', 'mode' => 'modal', 'modal' => 'billing_list', 'modal_btn' => 'Click to Assign Module Permissions?', 'read_perm' => 'invoices.view', 'write_perm' => 'invoices.manage', 'full_perm' => 'invoices.manage'],
                    ['key' => 'daily_bill_collection', 'label' => 'DAILY BILL COLLECTION', 'mode' => 'levels', 'read_perm' => 'invoices.view', 'write_perm' => 'payments.record', 'full_perm' => 'payments.record'],
                    ['key' => 'billing_invoice', 'label' => 'INVOICE', 'mode' => 'levels', 'read_perm' => 'invoices.view', 'write_perm' => 'invoices.manage', 'full_perm' => 'invoices.manage'],
                ],
            ],
            [
                'key' => 'mikrotik',
                'label' => 'MIKROTIK SERVER',
                'children' => [
                    ['key' => 'mk_server', 'label' => 'SERVER', 'mode' => 'levels', 'read_perm' => 'mikrotik.view', 'write_perm' => 'mikrotik.manage', 'full_perm' => 'mikrotik.manage'],
                    ['key' => 'mk_backup', 'label' => 'SERVER BACKUP', 'mode' => 'levels', 'read_perm' => 'mikrotik.manage', 'write_perm' => 'mikrotik.manage', 'full_perm' => 'mikrotik.manage'],
                    ['key' => 'mk_import', 'label' => 'IMPORT FROM MIKROTIK', 'mode' => 'levels', 'read_perm' => 'mikrotik.manage', 'write_perm' => 'mikrotik.manage', 'full_perm' => 'mikrotik.manage'],
                    ['key' => 'mk_bulk_import', 'label' => 'BULK CLIENTS IMPORT', 'mode' => 'levels', 'read_perm' => 'mikrotik.manage', 'write_perm' => 'mikrotik.manage', 'full_perm' => 'mikrotik.manage'],
                    ['key' => 'mk_monitoring', 'label' => 'ONLINE CLIENT MONITORING', 'mode' => 'levels', 'read_perm' => 'mikrotik.view', 'write_perm' => 'mikrotik.view', 'full_perm' => 'mikrotik.view'],
                    ['key' => 'mk_logs', 'label' => 'ROUTER LOGS', 'mode' => 'levels', 'read_perm' => 'mikrotik.view', 'write_perm' => 'mikrotik.view', 'full_perm' => 'mikrotik.view'],
                ],
            ],
            [
                'key' => 'hr',
                'label' => 'HR & PAYROLL',
                'children' => [
                    ['key' => 'hr_department', 'label' => 'DEPARTMENT', 'mode' => 'levels', 'read_perm' => 'employees.manage', 'write_perm' => 'employees.manage', 'full_perm' => 'employees.manage'],
                    ['key' => 'hr_payhead', 'label' => 'PAYHEAD', 'mode' => 'levels', 'read_perm' => 'employees.manage', 'write_perm' => 'employees.manage', 'full_perm' => 'employees.manage'],
                    ['key' => 'hr_payroll', 'label' => 'PAYROLL', 'mode' => 'levels', 'read_perm' => 'employees.manage', 'write_perm' => 'employees.manage', 'full_perm' => 'employees.manage'],
                    ['key' => 'hr_position', 'label' => 'POSITION', 'mode' => 'levels', 'read_perm' => 'employees.manage', 'write_perm' => 'employees.manage', 'full_perm' => 'employees.manage'],
                    ['key' => 'hr_payslip', 'label' => 'PAYSLIP', 'mode' => 'levels', 'read_perm' => 'employees.manage', 'write_perm' => 'employees.manage', 'full_perm' => 'employees.manage'],
                    ['key' => 'hr_add_employee', 'label' => 'ADD EMPLOYEE', 'mode' => 'levels', 'read_perm' => 'employees.manage', 'write_perm' => 'employees.manage', 'full_perm' => 'employees.manage'],
                    ['key' => 'hr_employee_list', 'label' => 'EMPLOYEE LIST', 'mode' => 'levels', 'read_perm' => 'employees.manage', 'write_perm' => 'employees.manage', 'full_perm' => 'employees.manage'],
                    ['key' => 'hr_salary_sheet', 'label' => 'SALARY SHEET', 'mode' => 'levels', 'read_perm' => 'employees.manage', 'write_perm' => 'employees.manage', 'full_perm' => 'employees.manage'],
                    ['key' => 'hr_resign_rule', 'label' => 'RESIGN RULE', 'mode' => 'levels', 'read_perm' => 'employees.manage', 'write_perm' => 'employees.manage', 'full_perm' => 'employees.manage'],
                    ['key' => 'hr_attendance', 'label' => 'ATTENDANCE & LEAVE', 'mode' => 'levels', 'read_perm' => 'employees.manage', 'write_perm' => 'employees.manage', 'full_perm' => 'employees.manage'],
                    ['key' => 'hr_tasks', 'label' => 'TASK MANAGEMENT', 'mode' => 'levels', 'read_perm' => 'tasks.view', 'write_perm' => 'tasks.view', 'full_perm' => 'employees.manage'],
                ],
            ],
            [
                'key' => 'pop',
                'label' => 'POP',
                'children' => [
                    ['key' => 'pop_package', 'label' => 'POP PACKAGE', 'mode' => 'levels', 'read_perm' => 'pops.manage', 'write_perm' => 'pops.manage', 'full_perm' => 'pops.manage'],
                    ['key' => 'pop_tariff', 'label' => 'TARIFF CONFIG', 'mode' => 'levels', 'read_perm' => 'pops.manage', 'write_perm' => 'pops.manage', 'full_perm' => 'pops.manage'],
                    ['key' => 'pop_add', 'label' => 'ADD POP', 'mode' => 'levels', 'read_perm' => 'pops.manage', 'write_perm' => 'pops.manage', 'full_perm' => 'pops.manage'],
                    ['key' => 'pop_list', 'label' => 'POP LIST', 'mode' => 'levels', 'read_perm' => 'pops.manage', 'write_perm' => 'pops.manage', 'full_perm' => 'pops.manage'],
                    ['key' => 'pop_funding', 'label' => 'POP FUNDING', 'mode' => 'levels', 'read_perm' => 'pops.manage', 'write_perm' => 'pops.manage', 'full_perm' => 'pops.manage'],
                    ['key' => 'pop_pgw', 'label' => 'PGW PAYMENTS & SETTLEMENT', 'mode' => 'levels', 'read_perm' => 'pops.manage', 'write_perm' => 'pops.manage', 'full_perm' => 'pops.manage'],
                    ['key' => 'pop_notice', 'label' => 'POP NOTICE', 'mode' => 'levels', 'read_perm' => 'pops.manage', 'write_perm' => 'pops.manage', 'full_perm' => 'pops.manage'],
                    ['key' => 'pop_diagram', 'label' => 'NETWORK DIAGRAM', 'mode' => 'levels', 'read_perm' => 'pops.manage', 'write_perm' => 'pops.manage', 'full_perm' => 'pops.manage'],
                ],
            ],
            [
                'key' => 'support',
                'label' => 'SUPPORT & TICKETING',
                'children' => [
                    ['key' => 'support_category', 'label' => 'SUPPORT CATEGORY', 'mode' => 'levels', 'read_perm' => 'tickets.view', 'write_perm' => 'tickets.manage', 'full_perm' => 'tickets.manage'],
                    ['key' => 'client_support', 'label' => 'CLIENT SUPPORT', 'mode' => 'levels', 'read_perm' => 'tickets.view', 'write_perm' => 'tickets.manage', 'full_perm' => 'tickets.manage'],
                    ['key' => 'support_history', 'label' => 'SUPPORT HISTORY', 'mode' => 'levels', 'read_perm' => 'tickets.view', 'write_perm' => 'tickets.view', 'full_perm' => 'tickets.view'],
                ],
            ],
            [
                'key' => 'reports',
                'label' => 'REPORTS & ANALYTICS',
                'children' => [
                    ['key' => 'reports_overview', 'label' => 'OPERATIONAL & FINANCIAL REPORTS', 'mode' => 'levels', 'read_perm' => 'reports.view', 'write_perm' => 'reports.view', 'full_perm' => 'reports.view'],
                ],
            ],
            [
                'key' => 'system',
                'label' => 'SYSTEM',
                'children' => [
                    ['key' => 'sys_app_users', 'label' => 'APP USERS / ROLES', 'mode' => 'levels', 'read_perm' => 'roles.manage', 'write_perm' => 'roles.manage', 'full_perm' => 'roles.manage'],
                    ['key' => 'sys_company_setup', 'label' => 'COMPANY SETUP', 'mode' => 'levels', 'read_perm' => 'settings.manage', 'write_perm' => 'settings.manage', 'full_perm' => 'settings.manage'],
                    ['key' => 'sys_payment_gateways', 'label' => 'PAYMENT GATEWAYS', 'mode' => 'levels', 'read_perm' => 'settings.manage', 'write_perm' => 'settings.manage', 'full_perm' => 'settings.manage'],
                    ['key' => 'sys_email_setup', 'label' => 'EMAIL SETUP', 'mode' => 'levels', 'read_perm' => 'settings.manage', 'write_perm' => 'settings.manage', 'full_perm' => 'settings.manage'],
                    ['key' => 'sys_system_setup', 'label' => 'SYSTEM SETUP', 'mode' => 'levels', 'read_perm' => 'settings.manage', 'write_perm' => 'settings.manage', 'full_perm' => 'settings.manage'],
                    ['key' => 'sys_activity_logs', 'label' => 'ACTIVITY LOGS', 'mode' => 'levels', 'read_perm' => 'logs.view', 'write_perm' => 'logs.view', 'full_perm' => 'logs.view'],
                ],
            ],
            [
                'key' => 'common',
                'label' => 'COMMON PERMISSIONS',
                'modal' => 'common',
                'modal_btn' => 'Click to Assign Module Permissions?',
                'children' => [],
            ],
        ];
    }

    /**
     * Flatten child/section definitions by module key.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function flatModules(): array
    {
        $map = [];
        foreach (self::sections() as $section) {
            if (empty($section['children'])) {
                $map[$section['key']] = $section;
            }
            foreach ($section['children'] ?? [] as $child) {
                $map[$child['key']] = $child;
            }
        }

        return $map;
    }

    /**
     * Derive Laravel permission keys to sync onto role_permissions from a saved module_matrix.
     *
     * @param  array<string, mixed>  $matrix
     * @return array<int, string>
     */
    public static function derivePermissionKeysFromMatrix(array $matrix): array
    {
        $keys = [];
        $modules = $matrix['modules'] ?? [];
        $subPerms = $matrix['sub_permissions'] ?? [];
        $flat = self::flatModules();

        foreach ($modules as $modKey => $level) {
            $lvl = strtolower((string) $level);
            if (! in_array($lvl, ['read', 'write', 'full'], true)) {
                continue;
            }
            $def = $flat[$modKey] ?? null;
            if (! $def) {
                continue;
            }
            if (! empty($def['read_perm'])) {
                $keys[] = $def['read_perm'];
            }
            if (in_array($lvl, ['write', 'full'], true)) {
                if (! empty($def['write_perm'])) {
                    $keys[] = $def['write_perm'];
                }
                if (! empty($def['full_perm'])) {
                    $keys[] = $def['full_perm'];
                }
            }
        }

        // Map granular sub-permissions into underlying route permissions
        if (! empty($subPerms['dashboard_cards'])) {
            $keys[] = 'dashboard.view';
        }
        if (! empty($subPerms['new_request'])) {
            $keys[] = 'requests.manage';
        }
        if (! empty($subPerms['add_new'])) {
            $keys[] = 'clients.manage';
            $keys[] = 'clients.view';
        }
        if (! empty($subPerms['client_list'])) {
            $keys[] = 'clients.view';
            $listItems = (array) $subPerms['client_list'];
            if (count(array_intersect($listItems, ['CUSTOMER BULK PROFILE CHANGE', 'BULK PACKAGE CHANGE', 'BIND ALL PPPOE MAC ADDRESS', 'UNBIND ALL PPPOE MAC ADDRESS'])) > 0) {
                $keys[] = 'clients.manage';
            }
        }
        if (! empty($subPerms['left_client'])) {
            $keys[] = 'clients.view';
        }
        if (! empty($subPerms['portal_manage'])) {
            $keys[] = 'roles.manage';
        }
        if (! empty($subPerms['billing_list'])) {
            $keys[] = 'invoices.view';
            $billItems = (array) $subPerms['billing_list'];
            if (in_array('CUSTOMER BILL RECEIVE', $billItems, true)) {
                $keys[] = 'payments.record';
            }
            if (count(array_intersect($billItems, ['EXPIRY DATE SET/UPDATE', 'BULK REMOVE FROM VIP CLIENT', 'BULK UPDATE TO VIP CLIENT', 'THANA CHANGE', 'DISTRICT CHANGE', 'BULK ZONE CHANGE', 'ADD BULK CLIENT EFFECTIVE DATES'])) > 0) {
                $keys[] = 'invoices.manage';
            }
        }
        foreach ((array) ($subPerms['common'] ?? []) as $cItem) {
            if (in_array($cItem, ['CUSTOMER DETAILS'], true)) {
                $keys[] = 'clients.view';
            }
            if (in_array($cItem, ['CUSTOMER EDIT', 'REGISTER NEW CLIENT', 'CLIENT DELETE', 'CHANGE CONTACT & PERSONAL REMARKS INFO', 'CUSTOMER ASSIGN TO EMPLOYEES', 'ENABLE SELECTED CLIENTS', 'DISABLE SELECTED CLIENTS', 'BULK STATUS CHANGE', 'CHANGE MIKROTIK STATUS', 'CLIENT INFO PASS TO MIKROTIK'], true)) {
                $keys[] = 'clients.view';
                $keys[] = 'clients.manage';
            }
            if (in_array($cItem, ['STATUS CHANGE SCHEDULER', 'PACKAGE CHANGE SCHEDULER'], true)) {
                $keys[] = 'subscriptions.manage';
            }
            if (in_array($cItem, ['GENERATED INVOICE EDIT'], true)) {
                $keys[] = 'invoices.manage';
            }
            if (in_array($cItem, ['ALLOW DISCOUNT EDIT (RECEIVE BILL)'], true)) {
                $keys[] = 'payments.record';
            }
        }

        return array_values(array_unique(array_filter($keys)));
    }

    /**
     * Resolve which access level (full / write / read) a Role holds for a given permission key.
     */
    public static function permissionLevelForRole(?Role $role, string $permissionKey): string
    {
        if (! $role) {
            return 'none';
        }
        if ($role->name === 'super_admin') {
            return 'full';
        }

        $matrix = $role->module_matrix;
        if (! is_array($matrix) || empty($matrix)) {
            // Legacy/seeded role without module_matrix: if permission is attached, treat as full for backward compat
            $role->loadMissing('permissions');

            return $role->permissions->contains('key', $permissionKey) ? 'full' : 'none';
        }

        $modules = $matrix['modules'] ?? [];
        $subPerms = $matrix['sub_permissions'] ?? [];
        $rank = ['none' => 0, 'read' => 1, 'write' => 2, 'full' => 3];
        $best = 'none';

        foreach (self::flatModules() as $modKey => $def) {
            $lvl = strtolower((string) ($modules[$modKey] ?? 'none'));
            if ($lvl === 'none' || ! isset($rank[$lvl])) {
                continue;
            }
            $matchesPerm = (($def['read_perm'] ?? '') === $permissionKey)
                || (($def['write_perm'] ?? '') === $permissionKey)
                || (($def['full_perm'] ?? '') === $permissionKey);

            if ($matchesPerm && $rank[$lvl] > $rank[$best]) {
                $best = $lvl;
            }
        }

        // Check granular common/sub permissions for matching permission keys
        $common = (array) ($subPerms['common'] ?? []);
        if ($permissionKey === 'clients.manage') {
            if (in_array('CLIENT DELETE', $common, true) && $rank['full'] > $rank[$best]) {
                $best = 'full';
            } elseif ((in_array('CUSTOMER EDIT', $common, true) || in_array('REGISTER NEW CLIENT', $common, true) || ! empty($subPerms['add_new'])) && $rank['write'] > $rank[$best]) {
                $best = 'write';
            }
        }
        if ($permissionKey === 'requests.manage' && ! empty($subPerms['new_request'])) {
            $nr = (array) $subPerms['new_request'];
            if (in_array('DELETE CUSTOMER ADD REQUEST', $nr, true) && $rank['full'] > $rank[$best]) {
                $best = 'full';
            } elseif (in_array('CUSTOMER NEW REQUEST ADD/UPDATE', $nr, true) && $rank['write'] > $rank[$best]) {
                $best = 'write';
            } elseif ($rank['read'] > $rank[$best]) {
                $best = 'read';
            }
        }
        if ($permissionKey === 'payments.record' && in_array('CUSTOMER BILL RECEIVE', (array) ($subPerms['billing_list'] ?? []), true) && $rank['write'] > $rank[$best]) {
            $best = 'write';
        }

        return $best;
    }

    /**
     * Determine required level ('read' | 'write' | 'full') for an incoming HTTP request.
     */
    public static function requiredLevelForRequest(Request $request): string
    {
        $method = strtoupper($request->method());
        $routeName = (string) ($request->route()?->getName() ?? '');

        if ($method === 'DELETE'
            || str_contains($routeName, '.destroy')
            || str_contains($routeName, '.delete')
            || str_contains($routeName, '.void')
            || str_contains($routeName, '.loginAs')
            || str_contains($routeName, '.toggleFlag')
            || str_contains($routeName, '.reject')
            || str_contains($routeName, '.cancel')
            || str_contains($routeName, '.bulkAction')
            || str_contains($routeName, '.bulkPaymentAction')
            || ($request->input('list_action') === 'delete')
            || str_starts_with((string) $request->input('pop_action'), 'delete_')
        ) {
            return 'full';
        }

        if (in_array($method, ['POST', 'PUT', 'PATCH'], true)
            || str_ends_with($routeName, '.create')
            || str_ends_with($routeName, '.edit')
        ) {
            return 'write';
        }

        return 'read';
    }
}
