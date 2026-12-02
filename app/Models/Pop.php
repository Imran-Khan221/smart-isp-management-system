<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pop extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'area',
        'address',
        'contact_person',
        'phone',
        'upstream_provider',
        'capacity_gbps',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'capacity_gbps' => 'decimal:2',
        ];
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
}
