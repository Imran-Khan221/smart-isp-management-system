<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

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

        return $this->managedPop;
    }

    public function isPopUser(): bool
    {
        return $this->hasRole('pop_user') || $this->pop_id !== null;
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
            if (! $pop || $pop->is_locked) {
                return false;
            }

            return in_array($permissionKey, $pop->resolveAllowedPermissions(), true);
        }

        if (is_array($this->custom_modules) && count($this->custom_modules) > 0) {
            return in_array($permissionKey, $this->custom_modules, true);
        }

        $this->loadMissing('role.permissions');

        return $this->role->permissions->contains('key', $permissionKey);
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
