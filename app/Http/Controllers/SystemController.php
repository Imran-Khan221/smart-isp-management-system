<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\RoleModuleCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SystemController extends Controller
{
    public const PORTAL_MENU_DEFAULTS = [
        'dashboard' => ['label' => 'Dashboard', 'icon' => 'bi-grid-1x2', 'enabled' => true],
        'profile' => ['label' => 'My Profile', 'icon' => 'bi-person-vcard', 'enabled' => true],
        'package' => ['label' => 'Package & Plan', 'icon' => 'bi-speedometer', 'enabled' => true],
        'invoices' => ['label' => 'My Invoices', 'icon' => 'bi-file-earmark-text', 'enabled' => true],
        'payments' => ['label' => 'Payment History', 'icon' => 'bi-wallet2', 'enabled' => true],
        'tickets' => ['label' => 'Support Tickets', 'icon' => 'bi-life-preserver', 'enabled' => true],
    ];

    protected function getPortalMenusConfig(): array
    {
        $row = Setting::where('key', 'client_portal_menus')->first();
        $saved = $row && $row->value ? (json_decode($row->value, true) ?: []) : [];
        $result = [];
        foreach (self::PORTAL_MENU_DEFAULTS as $key => $meta) {
            $result[$key] = array_merge($meta, [
                'enabled' => array_key_exists($key, $saved) ? (bool) $saved[$key] : $meta['enabled'],
            ]);
        }

        return $result;
    }

    public function appUsers(Request $request): View
    {
        $activeTab = $request->string('tab')->toString() ?: 'users';

        $usersQuery = User::with(['role.permissions', 'employee'])
            ->whereHas('role', fn ($q) => $q->where('name', '!=', 'customer'));

        if ($status = $request->string('status')->toString()) {
            $usersQuery->where('status', strtolower($status) === 'inactive' ? 'inactive' : 'active');
        }
        if ($employeeId = $request->integer('employee_id')) {
            $usersQuery->whereHas('employee', fn ($q) => $q->where('id', $employeeId));
        }
        if ($roleId = $request->integer('role_id')) {
            $usersQuery->where('role_id', $roleId);
        }
        if ($search = $request->string('search')->trim()->toString()) {
            $usersQuery->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $perPage = in_array((int) $request->get('per_page'), [10, 25, 50, 100], true) ? (int) $request->get('per_page') : 25;
        $users = $usersQuery->orderBy('id')->paginate($perPage)->withQueryString();

        $roles = Role::with('permissions')->withCount('users')->orderBy('id')->get();
        $staffRoles = $roles->where('name', '!=', 'customer')->values();
        $employees = Employee::orderBy('name')->get();
        $permissionsByModule = Permission::orderBy('module')->orderBy('id')->get()->groupBy('module');
        $portalMenus = $this->getPortalMenusConfig();
        $roleModuleSections = RoleModuleCatalog::sections();
        $subPermissionModals = RoleModuleCatalog::subPermissionModals();

        return view('system.app-users', compact(
            'activeTab',
            'users',
            'roles',
            'staffRoles',
            'employees',
            'permissionsByModule',
            'portalMenus',
            'roleModuleSections',
            'subPermissionModals',
            'perPage'
        ));
    }

    public function storeAppUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:80', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6'],
            'password_confirmation' => ['nullable', 'same:password'],
            'role_id' => ['required', 'exists:roles,id'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'override_modules' => ['nullable', 'boolean'],
            'custom_modules' => ['nullable', 'array'],
            'custom_modules.*' => ['string', 'max:80'],
        ]);

        $employee = ! empty($data['employee_id']) ? Employee::find($data['employee_id']) : null;
        $fullName = ! empty($data['name']) ? $data['name'] : ($employee?->name ?: $data['username']);

        $email = ! empty($data['email']) ? $data['email'] : ($employee?->email ?: '');
        if ($email === '' || User::where('email', $email)->exists()) {
            $email = $data['username'].'@staff.smartisp.local';
        }
        $phone = ! empty($data['phone']) ? $data['phone'] : ($employee?->phone ?: '01700000000');

        $customModules = $request->boolean('override_modules')
            ? array_values(array_unique($data['custom_modules'] ?? []))
            : null;

        $newUser = User::create([
            'role_id' => $data['role_id'],
            'name' => $fullName,
            'username' => $data['username'],
            'email' => $email,
            'phone' => $phone,
            'status' => $data['status'],
            'custom_modules' => $customModules,
            'password' => Hash::make($data['password']),
        ]);

        if ($employee) {
            Employee::where('user_id', $newUser->id)->update(['user_id' => null]);
            $employee->update(['user_id' => $newUser->id]);
        }

        ActivityLogger::log('user.created', "Created application user {$newUser->username}", $newUser);

        return redirect()->route('system.appUsers', ['tab' => 'users'])->with('success', "Application user '{$newUser->username}' created.");
    }

    public function updateAppUser(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:80', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:6'],
            'role_id' => ['required', 'exists:roles,id'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'override_modules' => ['nullable', 'boolean'],
            'custom_modules' => ['nullable', 'array'],
            'custom_modules.*' => ['string', 'max:80'],
        ]);

        $updates = [
            'name' => $data['name'],
            'username' => $data['username'],
            'role_id' => $data['role_id'],
            'phone' => $data['phone'] ?? $user->phone,
            'status' => $data['status'],
            'custom_modules' => $request->boolean('override_modules')
                ? array_values(array_unique($data['custom_modules'] ?? []))
                : null,
        ];
        if (! empty($data['email'])) {
            $updates['email'] = $data['email'];
        }
        if (! empty($data['password'])) {
            $updates['password'] = Hash::make($data['password']);
        }

        $user->update($updates);

        Employee::where('user_id', $user->id)->update(['user_id' => null]);
        if (! empty($data['employee_id'])) {
            Employee::whereKey($data['employee_id'])->update(['user_id' => $user->id]);
        }

        ActivityLogger::log('user.updated', "Updated application user {$user->username}", $user);

        return redirect()->route('system.appUsers', ['tab' => 'users'])->with('success', "Application user '{$user->username}' updated.");
    }

    public function toggleAppUserStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->id) {
            return back()->with('error', 'You cannot deactivate your own active session account.');
        }

        $newStatus = $user->status === 'active' ? 'inactive' : 'active';
        $user->update(['status' => $newStatus]);
        ActivityLogger::log('user.status_toggled', "Changed status of {$user->username} to {$newStatus}", $user);

        return back()->with('success', "User '{$user->username}' is now {$newStatus}.");
    }

    public function destroyAppUser(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->id || $user->hasRole('super_admin')) {
            return back()->with('error', 'Cannot delete your own or core Super Admin user.');
        }

        $uname = $user->username;
        Employee::where('user_id', $user->id)->update(['user_id' => null]);
        $user->delete();
        ActivityLogger::log('user.deleted', "Deleted application user {$uname}");

        return redirect()->route('system.appUsers', ['tab' => 'users'])->with('success', "Application user '{$uname}' deleted.");
    }

    public function roles(): View
    {
        $roles = Role::with('permissions')->withCount('users')->orderBy('id')->get();
        $permissionsByModule = Permission::orderBy('module')->orderBy('id')->get()->groupBy('module');

        return view('system.roles', compact('roles', 'permissionsByModule'));
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:80'],
            'redirect_url' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'not_assigned'])],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $slug = Str::slug($data['display_name'], '_');
        if ($slug === '' || Role::where('name', $slug)->exists()) {
            $slug .= '_'.Str::lower(Str::random(3));
        }

        $role = Role::create([
            'name' => $slug,
            'display_name' => $data['display_name'],
            'redirect_url' => $data['redirect_url'] ?? null,
            'status' => $data['status'] ?? 'active',
            'created_by' => auth()->user()?->username ?? 'admin',
            'description' => $data['description'] ?? 'Custom application staff group',
        ]);

        if (! empty($data['permissions'])) {
            $role->permissions()->sync($data['permissions']);
        }

        ActivityLogger::log('role.created', "Created role {$role->display_name}", $role);

        return redirect()->route('system.appUsers', ['tab' => 'roles'])->with('success', "Role '{$role->display_name}' created.");
    }

    public function updateRole(Request $request, Role $role): RedirectResponse
    {
        if (in_array($role->name, ['super_admin', 'customer', 'pop_user'], true)) {
            return back()->with('error', 'Default system roles cannot be edited.');
        }

        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:80'],
            'redirect_url' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'not_assigned'])],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $role->update([
            'display_name' => $data['display_name'],
            'redirect_url' => $data['redirect_url'] ?? null,
            'status' => $data['status'] ?? ($role->status ?: 'active'),
            'description' => $data['description'] ?? $role->description,
        ]);
        ActivityLogger::log('role.updated', "Updated role {$role->display_name}", $role);

        return redirect()->route('system.appUsers', ['tab' => 'roles'])->with('success', "Role '{$role->display_name}' updated.");
    }

    public function destroyRole(Role $role): RedirectResponse
    {
        if (in_array($role->name, ['super_admin', 'admin', 'customer', 'pop_user'], true)) {
            return back()->with('error', 'Core system roles cannot be deleted.');
        }
        if ($role->users()->exists()) {
            return back()->with('error', 'Reassign users in this role before deleting it.');
        }

        $label = $role->display_name;
        $role->permissions()->detach();
        $role->delete();
        ActivityLogger::log('role.deleted', "Deleted role {$label}");

        return redirect()->route('system.appUsers', ['tab' => 'roles'])->with('success', "Role '{$label}' deleted.");
    }

    public function storeRoleModules(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'modules' => ['nullable', 'array'],
            'modules.*' => ['nullable', Rule::in(['full', 'write', 'read', 'none'])],
            'sub_permissions' => ['nullable', 'array'],
            'sub_permissions.*' => ['nullable', 'array'],
            'sub_permissions.*.*' => ['string', 'max:150'],
        ]);

        $role = Role::findOrFail($data['role_id']);
        if (in_array($role->name, ['super_admin', 'customer'], true)) {
            return back()->with('error', 'Default system roles cannot have module overrides modified.');
        }

        $modules = [];
        foreach ((array) ($data['modules'] ?? []) as $modKey => $level) {
            $lvl = strtolower((string) $level);
            if (in_array($lvl, ['full', 'write', 'read'], true)) {
                $modules[(string) $modKey] = $lvl;
            }
        }

        $subPermissions = [];
        foreach ((array) ($data['sub_permissions'] ?? []) as $catKey => $items) {
            $cleanItems = array_values(array_unique(array_filter(array_map('strval', (array) $items))));
            if (! empty($cleanItems)) {
                $subPermissions[(string) $catKey] = $cleanItems;
            }
        }

        $matrix = [
            'modules' => $modules,
            'sub_permissions' => $subPermissions,
        ];

        $permissionKeys = RoleModuleCatalog::derivePermissionKeysFromMatrix($matrix);
        $permissionIds = empty($permissionKeys)
            ? []
            : Permission::whereIn('key', $permissionKeys)->pluck('id')->all();

        $role->permissions()->sync($permissionIds);
        $role->update([
            'module_matrix' => $matrix,
            'status' => (empty($modules) && empty($subPermissions)) ? 'not_assigned' : 'active',
            'created_by' => auth()->user()?->username ?? ($role->created_by ?: 'admin'),
        ]);

        ActivityLogger::log('role.modules_updated', "Updated role modules & permissions for {$role->display_name}", $role);

        return redirect()->route('system.appUsers', ['tab' => 'permissions'])
            ->with('success', "Role modules & permissions saved for '{$role->display_name}'.");
    }

    public function destroyRoleModules(Role $role): RedirectResponse
    {
        if (in_array($role->name, ['super_admin', 'admin', 'customer', 'pop_user'], true)) {
            return back()->with('error', 'Default role modules cannot be deleted.');
        }

        $role->permissions()->detach();
        $role->update([
            'module_matrix' => null,
            'status' => 'not_assigned',
        ]);

        ActivityLogger::log('role.modules_cleared', "Cleared module permissions for {$role->display_name}", $role);

        return redirect()->route('system.appUsers', ['tab' => 'permissions'])
            ->with('success', "Module permissions cleared for '{$role->display_name}'.");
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

    public function updatePortalMenus(Request $request): RedirectResponse
    {
        $enabled = array_map('strval', $request->input('portal_menus', []));
        $saved = [];
        foreach (array_keys(self::PORTAL_MENU_DEFAULTS) as $key) {
            $saved[$key] = in_array($key, $enabled, true);
        }

        Setting::updateOrCreate(
            ['key' => 'client_portal_menus'],
            ['group' => 'portal', 'value' => json_encode($saved)]
        );

        ActivityLogger::log('portal.menus_updated', 'Updated Customer Portal visible menus');

        return redirect()->route('system.appUsers', ['tab' => 'portal-menus'])->with('success', 'Client Portal menus updated.');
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

        $activeTab = $request->string('tab')->toString() ?: ($isPopUser ? 'zone' : 'system-setup');
        if ($isPopUser && in_array($activeTab, ['general', 'company-setup', 'payment-gateways', 'email-setup', 'system-setup'], true)) {
            $activeTab = 'zone';
        }
        $settings = Setting::orderBy('group')->orderBy('key')->get()->groupBy('group');
        $settingsMap = Setting::pluck('value', 'key')->all();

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

        $companyConfig = json_decode($settingsMap['company_setup_config'] ?? '{}', true) ?: [
            'company_name' => $settingsMap['company_name'] ?? 'Smart ISP Network',
            'tagline' => 'High-Speed Fiber Broadband Provider',
            'phone' => $settingsMap['company_phone'] ?? '01700000000',
            'email' => $settingsMap['company_email'] ?? 'support@smartisp.local',
            'address' => $settingsMap['company_address'] ?? 'Mirpur-10, Dhaka-1216',
            'website' => 'https://smartisp.local',
            'invoice_footer' => 'Thank you for choosing Smart ISP.',
        ];

        $gatewayConfig = json_decode($settingsMap['payment_gateways_config'] ?? '{}', true) ?: [
            'bkash' => ['enabled' => true, 'mode' => 'sandbox', 'merchant_number' => '01700000001', 'app_key' => ''],
            'nagad' => ['enabled' => true, 'mode' => 'sandbox', 'merchant_number' => '01700000002', 'app_key' => ''],
            'sslcommerz' => ['enabled' => false, 'mode' => 'sandbox', 'merchant_number' => '', 'app_key' => ''],
            'rocket' => ['enabled' => false, 'mode' => 'sandbox', 'merchant_number' => '', 'app_key' => ''],
            'bank_transfer' => ['enabled' => true, 'mode' => 'live', 'merchant_number' => 'DBBL-1011200044', 'app_key' => 'Dhaka Main Branch'],
        ];

        $emailConfig = json_decode($settingsMap['email_smtp_config'] ?? '{}', true) ?: [
            'mailer' => 'smtp',
            'host' => 'smtp.gmail.com',
            'port' => '587',
            'encryption' => 'tls',
            'username' => '',
            'from_address' => 'noreply@smartisp.local',
            'from_name' => 'Smart ISP Billing',
        ];

        $systemConfig = json_decode($settingsMap['system_setup_config'] ?? '{}', true) ?: [
            'app_name' => 'Smart ISP Management System',
            'timezone' => 'Asia/Dhaka',
            'currency_symbol' => '৳',
            'auto_invoice_day' => '1',
            'grace_days' => '5',
            'mikrotik_default_mode' => $settingsMap['mikrotik_default_mode'] ?? 'live',
            'portal_enabled' => '1',
            'sms_enabled' => '0',
        ];

        return view('system.settings', compact(
            'settings',
            'activeTab',
            'tabItems',
            'companyConfig',
            'gatewayConfig',
            'emailConfig',
            'systemConfig'
        ));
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

        $setupSection = $request->string('setup_section')->toString();

        if ($setupSection === 'company-setup') {
            $company = $request->validate([
                'company_name' => ['required', 'string', 'max:150'],
                'tagline' => ['nullable', 'string', 'max:200'],
                'phone' => ['nullable', 'string', 'max:50'],
                'email' => ['nullable', 'email', 'max:150'],
                'address' => ['nullable', 'string', 'max:300'],
                'website' => ['nullable', 'string', 'max:150'],
                'invoice_footer' => ['nullable', 'string', 'max:300'],
            ]);
            Setting::updateOrCreate(['key' => 'company_setup_config'], ['group' => 'company', 'value' => json_encode($company)]);
            Setting::updateOrCreate(['key' => 'company_name'], ['group' => 'company', 'value' => $company['company_name']]);
            ActivityLogger::log('settings.company_updated', 'Updated Company SetUp profile');

            return redirect()->route('system.settings', ['tab' => 'company-setup'])->with('success', 'Company SetUp saved successfully.');
        }

        if ($setupSection === 'payment-gateways') {
            $existing = json_decode((string) Setting::where('key', 'payment_gateways_config')->value('value'), true) ?: [];
            $inputGws = $request->input('gateways', []);
            $payload = [];
            foreach (['bkash', 'nagad', 'sslcommerz', 'rocket', 'bank_transfer'] as $gw) {
                $row = $inputGws[$gw] ?? [];
                $prev = $existing[$gw] ?? [];
                $mode = $row['mode'] ?? ($prev['mode'] ?? 'sandbox');
                $payload[$gw] = [
                    'enabled' => ! empty($row['enabled']),
                    'mode' => in_array($mode, ['sandbox', 'live'], true) ? $mode : 'sandbox',
                    'merchant_number' => trim((string) ($row['merchant_number'] ?? '')),
                    'app_key' => trim((string) ($row['app_key'] ?? '')),
                    'app_secret' => ! empty($row['app_secret']) ? trim((string) $row['app_secret']) : ($prev['app_secret'] ?? ''),
                ];
            }
            Setting::updateOrCreate(['key' => 'payment_gateways_config'], ['group' => 'billing', 'value' => json_encode($payload)]);
            ActivityLogger::log('settings.gateways_updated', 'Updated Payment Gateways configuration');

            return redirect()->route('system.settings', ['tab' => 'payment-gateways'])->with('success', 'Payment Gateways saved successfully.');
        }

        if ($setupSection === 'email-setup') {
            $existing = json_decode((string) Setting::where('key', 'email_smtp_config')->value('value'), true) ?: [];
            $mail = $request->validate([
                'mailer' => ['required', Rule::in(['smtp', 'sendmail', 'log'])],
                'host' => ['nullable', 'string', 'max:150'],
                'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
                'encryption' => ['nullable', Rule::in(['tls', 'ssl', 'none'])],
                'username' => ['nullable', 'string', 'max:150'],
                'password' => ['nullable', 'string', 'max:150'],
                'from_address' => ['nullable', 'email', 'max:150'],
                'from_name' => ['nullable', 'string', 'max:150'],
            ]);
            if (empty($mail['password'])) {
                $mail['password'] = $existing['password'] ?? '';
            }
            Setting::updateOrCreate(['key' => 'email_smtp_config'], ['group' => 'email', 'value' => json_encode($mail)]);
            ActivityLogger::log('settings.email_updated', 'Updated EMail SetUp SMTP settings');

            return redirect()->route('system.settings', ['tab' => 'email-setup'])->with('success', 'EMail SetUp saved successfully.');
        }

        if ($setupSection === 'system-setup') {
            $sys = $request->validate([
                'app_name' => ['required', 'string', 'max:150'],
                'timezone' => ['required', 'string', 'max:80'],
                'currency_symbol' => ['required', 'string', 'max:10'],
                'auto_invoice_day' => ['required', 'integer', 'min:1', 'max:28'],
                'grace_days' => ['required', 'integer', 'min:0', 'max:31'],
                'mikrotik_default_mode' => ['required', Rule::in(['live'])],
                'portal_enabled' => ['nullable'],
                'sms_enabled' => ['nullable'],
            ]);
            $sys['portal_enabled'] = $request->boolean('portal_enabled') ? '1' : '0';
            $sys['sms_enabled'] = $request->boolean('sms_enabled') ? '1' : '0';
            Setting::updateOrCreate(['key' => 'system_setup_config'], ['group' => 'system', 'value' => json_encode($sys)]);
            Setting::updateOrCreate(['key' => 'mikrotik_default_mode'], ['group' => 'mikrotik', 'value' => $sys['mikrotik_default_mode']]);
            ActivityLogger::log('settings.system_updated', 'Updated System SetUp configuration');

            return redirect()->route('system.settings', ['tab' => 'system-setup'])->with('success', 'System SetUp saved successfully.');
        }

        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($data['settings'] as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value ?? '']);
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
