<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'pop_id',
        'name',
        'username',
        'email',
        'phone',
        'status',
        'custom_modules',
        'avatar_path',
        'last_login_at',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'custom_modules' => 'array',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class);
    }

    public function managedPop(): HasOne
    {
        return $this->hasOne(Pop::class, 'user_id');
    }

    public function activePop(): ?Pop
    {
        if ($this->pop_id) {
            return $this->pop;
        }

        if ($this->managedPop) {
            return $this->managedPop;
        }

        if ($this->employee && $this->employee->pop_id) {
            return $this->employee->pop;
        }

        return null;
    }

    public function isPopUser(): bool
    {
        return $this->hasRole('pop_user') || $this->pop_id !== null;
    }

    public function assignedEmployeeId(): ?int
    {
        if (! Schema::hasTable('employees')) {
            return null;
        }

        if (Schema::hasColumn('employees', 'user_id')) {
            $empId = Employee::where('user_id', $this->id)->value('id');
            if ($empId) {
                return (int) $empId;
            }

            $unlinkedId = Employee::whereKey($this->id)->whereNull('user_id')->value('id');

            return $unlinkedId ? (int) $unlinkedId : null;
        }

        return Employee::whereKey($this->id)->exists() ? (int) $this->id : null;
    }

    public function scopeClientsForUser(Builder $query): Builder
    {
        if ($this->hasRole('super_admin') || $this->hasRole('admin')) {
            return $query;
        }

        $empId = $this->assignedEmployeeId();

        if ($this->isPopUser()) {
            $popId = $this->activePop()?->id;

            if ($popId && $empId) {
                return $query->where(function (Builder $q) use ($popId, $empId) {
                    $q->where('pop_id', $popId)
                        ->orWhere('assigned_technician_id', $empId);
                });
            }

            if ($popId) {
                return $query->where('pop_id', $popId);
            }

            if ($empId) {
                return $query->where('assigned_technician_id', $empId);
            }

            return $query->whereRaw('1 = 0');
        }

        if ($this->hasRole('technician')) {
            return $empId ? $query->where('assigned_technician_id', $empId) : $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public function canAccessClient(?Client $client): bool
    {
        if (! $client) {
            return false;
        }

        if ($this->hasRole('super_admin') || $this->hasRole('admin')) {
            return true;
        }

        $empId = $this->assignedEmployeeId();

        if ($this->isPopUser()) {
            $popId = $this->activePop()?->id;

            if ($popId && (int) $client->pop_id === (int) $popId) {
                return true;
            }

            if ($empId && (int) $client->assigned_technician_id === (int) $empId) {
                return true;
            }

            return false;
        }

        if ($this->hasRole('technician')) {
            return $empId !== null && (int) $client->assigned_technician_id === $empId;
        }

        return true;
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function client(): HasOne
    {
        return $this->hasOne(Client::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(SystemNotification::class, 'user_id')->latest();
    }

    public function hasRole(string|array $roles): bool
    {
        $roleName = $this->role?->name;
        if (! $roleName) {
            return false;
        }

        return in_array($roleName, (array) $roles, true);
    }

    public function hasPermission(string $permissionKey): bool
    {
        if (! $this->role) {
            return false;
        }

        if ($this->role->name === 'super_admin') {
            return true;
        }

        if ($this->isPopUser()) {
            $pop = $this->activePop();
            if ($pop) {
                if ($pop->is_locked) {
                    return false;
                }

                return in_array($permissionKey, $pop->resolveAllowedPermissions(), true);
            }
            // App user assigned POP Operator role without a linked POP entity:
            // allow checking custom_modules / role matrix / role permissions below.
        }

        if (is_array($this->custom_modules) && count($this->custom_modules) > 0) {
            return in_array($permissionKey, $this->custom_modules, true);
        }

        $this->loadMissing('role.permissions');

        if (! $this->role->permissions->contains('key', $permissionKey)) {
            return false;
        }

        if (is_array($this->role->module_matrix) && ! empty($this->role->module_matrix)) {
            return \App\Support\RoleModuleCatalog::permissionLevelForRole($this->role, $permissionKey) !== 'none';
        }

        return true;
    }

    /**
     * Check whether the user meets a minimum access level ('read' | 'write' | 'full')
     * for the given permission key.
     */
    public function canPerformAction(string $permissionKey, string $level = 'full'): bool
    {
        if (! $this->role || $this->status !== 'active') {
            return false;
        }

        if ($this->role->name === 'super_admin') {
            return true;
        }

        if ($this->isPopUser()) {
            $pop = $this->activePop();
            if ($pop) {
                return $this->hasPermission($permissionKey);
            }
        }

        if (is_array($this->custom_modules) && count($this->custom_modules) > 0) {
            return in_array($permissionKey, $this->custom_modules, true);
        }

        $this->loadMissing('role.permissions');
        if (! $this->role->permissions->contains('key', $permissionKey)) {
            return false;
        }

        if (is_array($this->role->module_matrix) && ! empty($this->role->module_matrix)) {
            $rank = ['none' => 0, 'read' => 1, 'write' => 2, 'full' => 3];
            $granted = \App\Support\RoleModuleCatalog::permissionLevelForRole($this->role, $permissionKey);

            return ($rank[$granted] ?? 0) >= ($rank[$level] ?? 3);
        }

        return true;
    }

    /**
     * Check whether the user is allowed to view a specific dashboard KPI card/chart.
     */
    public function hasDashboardCard(string $cardName): bool
    {
        if (! $this->role || $this->status !== 'active') {
            return false;
        }

        if ($this->role->name === 'super_admin' || $this->isPopUser()) {
            return true;
        }

        $cards = $this->role->module_matrix['sub_permissions']['dashboard_cards'] ?? null;
        if (! is_array($cards) || count($cards) === 0) {
            return true;
        }

        $normalize = static fn (string $v): string => match (strtoupper(trim($v))) {
            'TOTAL POP CLIENTS' => 'TOTAL POP CLIENT',
            default => strtoupper(trim($v)),
        };

        $needle = $normalize($cardName);
        foreach ($cards as $c) {
            if ($normalize((string) $c) === $needle) {
                return true;
            }
        }

        return false;
    }

    public function isCustomer(): bool
    {
        return $this->hasRole('customer');
    }

    public function isStaff(): bool
    {
        return ! $this->isCustomer();
    }
}
