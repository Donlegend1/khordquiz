<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\NewContentReleased;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

/**
 * Sends a "new quizzes / new features" announcement to every active member.
 * Each member still gets it the way Settings → "Notify me by" says (in-app,
 * in-app + email, or not at all).
 */
class Announcements
{
    public const CHUNK = 500;

    /**
     * @return Builder<User>
     */
    public function recipients(): Builder
    {
        return User::query()->whereNull('suspended_at');
    }

    /**
     * @return int How many members it was sent to.
     */
    public function send(string $title, string $body, ?string $url = null): int
    {
        $sent = 0;

        $this->recipients()->chunkById(self::CHUNK, function ($members) use ($title, $body, $url, &$sent) {
            Notification::send($members, new NewContentReleased($title, $body, $url));
            $sent += $members->count();
        });

        return $sent;
    }
}
