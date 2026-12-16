<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = ['name', 'display_name', 'description', 'module_matrix', 'redirect_url', 'status', 'created_by'];

    protected function casts(): array
    {
        return [
            'module_matrix' => 'array',
        ];
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function hasPermission(string $permissionKey): bool
    {
        if ($this->name === 'super_admin') {
            return true;
        }

        return $this->permissions->contains('key', $permissionKey);
    }
}
