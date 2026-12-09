<?php

namespace App\Notifications;

use App\Notifications\Concerns\DeliveredByPreference;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * A progress milestone (first quiz, streaks, a finished category or skill-level
 * path, a newly unlocked level or achievement). `milestone` is a stable key
 * such as "streak-7" or "category:Intervals", so each one is celebrated once
 * (see App\Services\Milestones).
 */
class MilestoneReached extends Notification
{
    use DeliveredByPreference, Queueable;

    /**
     * @param  array<string, string|int>  $params
     */
    public function __construct(
        public string $milestone,
        public string $title,
        public string $body,
        public array $params = [],
        public ?string $url = null,
    ) {}

    /**
     * @return array{kind: string, milestone: string, title: string, body: string, params: array<string, string|int>, url?: string}
     */
    public function toArray(object $notifiable): array
    {
        return array_filter([
            'kind' => 'milestone',
            'milestone' => $this->milestone,
            'title' => $this->title,
            'body' => $this->body,
            'params' => $this->params,
            'url' => $this->url,
        ], fn ($value) => $value !== null);
    }
}
