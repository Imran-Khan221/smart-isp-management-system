<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Server extends Model
{
    use HasFactory;

    public const ROUTEROS_VERSIONS = [
        'RouterOS v6.42 or older (Legacy)' => 'RouterOS v6.42 or older (Legacy MD5 Auth)',
        'RouterOS v6.43' => 'RouterOS v6.43',
        'RouterOS v6.44' => 'RouterOS v6.44',
        'RouterOS v6.45' => 'RouterOS v6.45',
        'RouterOS v6.46' => 'RouterOS v6.46',
        'RouterOS v6.47' => 'RouterOS v6.47 (Long-Term)',
        'RouterOS v6.48' => 'RouterOS v6.48 (Long-Term)',
        'RouterOS v6.49' => 'RouterOS v6.49 (Long-Term)',
        'RouterOS v6.43 - v6.49' => 'RouterOS v6.43 to v6.49 (All 6.4x)',
        'RouterOS v7.0 - v7.16+' => 'RouterOS v7.0 to v7.16+ (Latest v7)',
    ];

    public function shortVersionLabel(): string
    {
        $ver = (string) ($this->routeros_version ?: 'RouterOS v6.43 - v6.49');

        return match ($ver) {
            'Version 6.43 or older', 'RouterOS v6.42 or older (Legacy)' => 'v6.42 (Legacy)',
            'Version greater 6.43 or older 7.0', 'RouterOS v6.43 - v6.49' => 'v6.43 - v6.49',
            'Newer than version 7.0', 'RouterOS v7.0 - v7.16+' => 'v7.x+',
            default => str_replace('RouterOS ', '', $ver),
        };
    }

    protected $fillable = [
        'pop_id',
        'name',
        'host',
        'api_port',
        'username_encrypted',
        'password_encrypted',
        'routeros_version',
        'timeout_seconds',
        'mode',
        'is_enabled',
        'connection_status',
        'last_synced_at',
        'last_error',
        'notes',
    ];

    protected $hidden = [
        'username_encrypted',
        'password_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'username_encrypted' => 'encrypted',
            'password_encrypted' => 'encrypted',
            'is_enabled' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function backups(): HasMany
    {
        return $this->hasMany(ServerBackup::class)->latest();
    }

    public function operationLogs(): HasMany
    {
        return $this->hasMany(RouterOperationLog::class)->latest();
    }

    public function maskedUsername(): string
    {
        $username = (string) ($this->username_encrypted ?? '');
        if ($username === '') {
            return '';
        }

        $len = strlen($username);
        if ($len <= 2) {
            return str_repeat('*', $len);
        }

        return substr($username, 0, 2).str_repeat('*', max($len - 2, 4));
    }
}
