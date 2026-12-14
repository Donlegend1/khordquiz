<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

/**
 * A member's notifications as the web Notifications page and the mobile app
 * both show them. `title` and `body` are English translation keys with
 * `:placeholders` filled from `params`.
 */
class NotificationFeed
{
    public const LIMIT = 100;

    /**
     * @return Collection<int, array{id: string, kind: string, title: string, body: string, params: array<string, mixed>, url: ?string, at: string, read: bool}>
     */
    public static function latestFor(User $user): Collection
    {
        return $user->notifications()
            ->latest()
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (DatabaseNotification $notification): array => self::present($notification));
    }

    /**
     * @return array{id: string, kind: string, title: string, body: string, params: array<string, mixed>, url: ?string, at: string, read: bool}
     */
    public static function present(DatabaseNotification $notification): array
    {
        return [
            'id' => $notification->id,
            'kind' => $notification->data['kind'] ?? 'general',
            'title' => $notification->data['title'] ?? '',
            'body' => $notification->data['body'] ?? '',
            'params' => $notification->data['params'] ?? [],
            'url' => $notification->data['url'] ?? null,
            'at' => $notification->created_at->toIso8601String(),
            'read' => $notification->read_at !== null,
        ];
    }
}
