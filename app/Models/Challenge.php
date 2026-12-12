<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Challenge extends Model
{
    protected $fillable = ['user_id', 'mine', 'slug', 'total', 'from_name', 'from_avatar', 'from_score', 'sent_at'];

    protected function casts(): array
    {
        return [
            'mine' => 'boolean',
            'sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(ChallengeResult::class);
    }

    /**
     * Where the challenge stands for its owner: "your-turn" (sent to them,
     * not played yet), "waiting" (no opposing score yet), "won", "lost",
     * "draw", or "played" (a sent challenge several friends have played).
     * Expects the results relation to be loaded.
     *
     * @return array{status: string, you: ?int, them: ?int, opponent: ?string}
     */
    public function outcome(): array
    {
        $opponentResult = $this->mine ? $this->results->first() : null;
        $youScore = $this->mine ? $this->from_score : ($this->results->first()->score ?? null);
        $theirScore = $this->mine ? $opponentResult?->score : $this->from_score;

        $status = 'waiting';
        if (! $this->mine && $this->results->isEmpty()) {
            $status = 'your-turn';
        } elseif ($youScore !== null && $theirScore !== null) {
            $status = $youScore > $theirScore ? 'won' : ($youScore < $theirScore ? 'lost' : 'draw');
        }
        if ($this->mine && $this->results->count() > 1) {
            $status = 'played';
        }

        return [
            'status' => $status,
            'you' => $youScore,
            'them' => $theirScore,
            'opponent' => $this->mine ? $opponentResult?->name : $this->from_name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'mine' => $this->mine,
            'slug' => $this->slug,
            'total' => $this->total,
            'sent_at' => $this->sent_at?->toIso8601String(),
            'from' => [
                'name' => $this->from_name,
                'avatar' => $this->from_avatar,
                'score' => $this->from_score,
            ],
            'results' => $this->results->map(fn (ChallengeResult $result) => [
                'name' => $result->name,
                'avatar' => $result->avatar,
                'score' => $result->score,
            ])->all(),
        ];
    }
}
