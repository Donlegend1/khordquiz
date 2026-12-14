<?php

namespace App\Notifications;

use App\Notifications\Concerns\DeliveredByPreference;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * An announcement about new quizzes or features, written by an admin
 * (Admin → Announcements, or `php artisan notifications:announce`). The text
 * is shown as written rather than translated.
 */
class NewContentReleased extends Notification
{
    use DeliveredByPreference, Queueable;

    public function __construct(public string $title, public string $body, public ?string $url = null) {}

    /**
     * @return array{kind: string, title: string, body: string, params: array{}, url?: string}
     */
    public function toArray(object $notifiable): array
    {
        return array_filter([
            'kind' => 'news',
            'title' => $this->title,
            'body' => $this->body,
            'params' => [],
            'url' => $this->url,
        ], fn ($value) => $value !== null);
    }
}
