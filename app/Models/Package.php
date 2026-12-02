<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'download_speed_mbps',
        'upload_speed_mbps',
        'monthly_price',
        'installation_fee',
        'validity_days',
        'mikrotik_profile',
        'description',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'monthly_price' => 'decimal:2',
            'installation_fee' => 'decimal:2',
        ];
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function speedLabel(): string
    {
        return "{$this->download_speed_mbps}M / {$this->upload_speed_mbps}M";
    }
}
