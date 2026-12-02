<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerBackup extends Model
{
    protected $fillable = [
        'server_id',
        'created_by',
        'backup_name',
        'file_path',
        'file_size_kb',
        'mode',
        'status',
        'notes',
    ];

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
