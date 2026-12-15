<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Server extends Model
{
    use HasFactory;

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
