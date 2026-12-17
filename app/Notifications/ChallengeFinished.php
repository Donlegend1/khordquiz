<?php

namespace App\Notifications;

use App\Models\Challenge;
use App\Models\ChallengeResult;
use App\Notifications\Concerns\DeliveredByPreference;
use App\Support\MobileCatalog;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * A friend finished a challenge the member sent, so their score is in.
 */
class ChallengeFinished extends Notification
{
    use DeliveredByPreference, Queueable;

    public function __construct(public Challenge $challenge, public ChallengeResult $result) {}

    /**
     * @return array{kind: string, title: string, body: string, params: array{friend: string, quiz: string, score: int, yours: int, total: int}, outcome: string, challenge_id: int}
     */
    public function toArray(object $notifiable): array
    {
        $yours = (int) $this->challenge->from_score;
        $theirs = (int) $this->result->score;
        $outcome = $yours > $theirs ? 'won' : ($yours < $theirs ? 'lost' : 'draw');

        return [
            'kind' => 'challenge',
            'title' => ':friend finished your challenge',
            'body' => match ($outcome) {
                'won' => ':friend scored :score/:total on :quiz. You win with :yours/:total!',
                'lost' => ':friend scored :score/:total on :quiz and beat your :yours/:total. Time for a rematch?',
                default => ':friend scored :score/:total on :quiz. It’s a tie!',
            },
            'params' => [
                'friend' => $this->result->name,
                'quiz' => MobileCatalog::find($this->challenge->slug)['name'] ?? $this->challenge->slug,
                'score' => $theirs,
                'yours' => $yours,
                'total' => (int) $this->challenge->total,
            ],
            'outcome' => $outcome,
            'challenge_id' => $this->challenge->id,
        ];
    }
}
