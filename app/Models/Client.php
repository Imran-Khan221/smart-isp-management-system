<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'pop_id',
        'package_id',
        'server_id',
        'assigned_technician_id',
        'customer_id',
        'name',
        'phone',
        'email',
        'nid_number',
        'address',
        'area',
        'zone',
        'sub_zone',
        'box',
        'olt',
        'connection_type',
        'protocol',
        'pppoe_username',
        'pppoe_password_encrypted',
        'ip_address',
        'mac_address',
        'mac_locked',
        'installation_date',
        'subscription_start_date',
        'monthly_fee',
        'is_waiver',
        'status',
        'is_online',
        'online_status',
        'mikrotik_status',
        'session_uptime',
        'last_logout_at',
        'left_at',
        'left_reason',
        'notes',
    ];

    protected $hidden = [
        'pppoe_password_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'pppoe_password_encrypted' => 'encrypted',
            'installation_date' => 'date',
            'subscription_start_date' => 'date',
            'left_at' => 'date',
            'monthly_fee' => 'decimal:2',
            'is_waiver' => 'boolean',
            'mac_locked' => 'boolean',
            'is_online' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function assignedTechnician(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_technician_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class)->latest();
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->where('status', 'active')->latestOfMany();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('invoice_date');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('payment_date');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class)->latest();
    }
}
