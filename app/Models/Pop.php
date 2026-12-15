<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pop extends Model
{
    use HasFactory;

    public const MENU_LIST = [
        'CONFIGURATION',
        'MIKROTIK CLIENT',
        'EMPLOYEE',
        'CLIENT',
        'BILLING',
        'MONITORING',
        'CLIENT SUPPORT',
        'SMS SERVICE',
        'REPORT',
        'FUND HISTORY',
        'TUTORIALS',
        'VOICE CALL',
    ];

    public const MENU_PERMISSION_MAP = [
        'CONFIGURATION' => ['packages.view', 'packages.manage', 'settings.manage'],
        'MIKROTIK CLIENT' => ['mikrotik.view', 'mikrotik.manage'],
        'EMPLOYEE' => ['employees.manage', 'tasks.view'],
        'CLIENT' => ['clients.view', 'clients.manage', 'requests.manage', 'subscriptions.manage'],
        'BILLING' => ['invoices.view', 'invoices.manage', 'payments.record'],
        'MONITORING' => ['mikrotik.view'],
        'CLIENT SUPPORT' => ['tickets.view', 'tickets.manage'],
        'REPORT' => ['reports.view'],
        'FUND HISTORY' => ['pops.manage'],
    ];

    protected $fillable = [
        'user_id',
        'server_id',
        'code',
        'pop_prefix',
        'pop_type',
        'tariff_name',
        'commission_percent',
        'wallet_balance',
        'min_recharge',
        'name',
        'company_name',
        'area',
        'district',
        'upazila',
        'address',
        'contact_person',
        'phone',
        'email',
        'upstream_provider',
        'capacity_gbps',
        'status',
        'client_enabled',
        'fund_start',
        'is_locked',
        'full_permission',
        'pop_menus',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'capacity_gbps' => 'decimal:2',
            'commission_percent' => 'decimal:2',
            'wallet_balance' => 'decimal:2',
            'min_recharge' => 'decimal:2',
            'client_enabled' => 'boolean',
            'fund_start' => 'boolean',
            'is_locked' => 'boolean',
            'full_permission' => 'boolean',
            'pop_menus' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function servers(): HasMany
    {
        return $this->hasMany(Server::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public static function allPopAssignablePermissions(): array
    {
        return [
            'dashboard.view',
            'clients.view', 'clients.manage', 'requests.manage', 'subscriptions.manage',
            'packages.view', 'packages.manage',
            'invoices.view', 'invoices.manage', 'payments.record',
            'mikrotik.view', 'mikrotik.manage',
            'tickets.view', 'tickets.manage',
            'employees.manage', 'tasks.view',
            'pops.manage', 'reports.view', 'logs.view', 'settings.manage',
        ];
    }

    public function hasMenu(string $menu): bool
    {
        if ($this->full_permission) {
            return true;
        }

        $menus = is_array($this->pop_menus) ? $this->pop_menus : [];

        return in_array($menu, $menus, true);
    }

    public function resolveAllowedPermissions(): array
    {
        if ($this->is_locked) {
            return [];
        }

        if ($this->full_permission) {
            return self::allPopAssignablePermissions();
        }

        $permissions = ['dashboard.view'];
        $menus = is_array($this->pop_menus) ? $this->pop_menus : [];

        foreach ($menus as $menu) {
            if (isset(self::MENU_PERMISSION_MAP[$menu])) {
                $permissions = array_merge($permissions, self::MENU_PERMISSION_MAP[$menu]);
            }
        }

        return array_values(array_unique($permissions));
    }

    public function effectiveCommissionPercent(): float
    {
        return max(0, min(100, (float) ($this->commission_percent ?? 20)));
    }
}
