<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;

class NotificationFeed
{
    public static function latestFor(User $user): array
    {
        return $user->notifications()
            ->limit(50)
            ->get()
            ->map(function (DatabaseNotification $notification): array {
                $data = $notification->data;

                return [
                    'id' => $notification->id,
                    'kind' => $data['kind'] ?? 'general',
                    'title' => $data['title'] ?? 'Notification',
                    'body' => $data['body'] ?? '',
                    'params' => $data['params'] ?? [],
                    'url' => $data['url'] ?? null,
                    'at' => $notification->created_at->toIso8601String(),
                    'read' => $notification->read_at !== null,
                ];
            })
            ->all();
    }
}
