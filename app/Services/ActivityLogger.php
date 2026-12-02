<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public static function log(
        string $action,
        string $description,
        ?Model $entity = null,
        array $properties = [],
        ?User $user = null
    ): ActivityLog {
        $actor = $user ?? Auth::user();

        return ActivityLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'entity_type' => $entity ? class_basename($entity) : null,
            'entity_id' => $entity?->getKey(),
            'description' => $description,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'properties' => $properties ?: null,
        ]);
    }

    public static function notify(
        User $recipient,
        string $title,
        string $message,
        string $type = 'info',
        ?string $link = null
    ): SystemNotification {
        return SystemNotification::create([
            'user_id' => $recipient->id,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'link' => $link,
        ]);
    }
}
