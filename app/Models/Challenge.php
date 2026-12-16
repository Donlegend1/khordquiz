<?php

namespace App\Models;

use App\Support\MobileCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Challenge extends Model
{
    protected $fillable = [
        'user_id', 'source_challenge_id', 'mine', 'slug', 'quiz_id', 'total',
        'question_sequence', 'reference_note_sequence', 'sound',
        'from_name', 'from_avatar', 'from_score', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'mine' => 'boolean',
            'sent_at' => 'datetime',
            'question_sequence' => 'array',
            'reference_note_sequence' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Challenge $challenge): void {
            $challenge->token ??= Str::random(32);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /** The sender's challenge this received copy was accepted from. */
    public function source(): BelongsTo
    {
        return $this->belongsTo(Challenge::class, 'source_challenge_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(ChallengeResult::class);
    }

    /** The link a member sends to a friend. */
    public function shareUrl(): string
    {
        return route('challenges.accept', $this->token);
    }

    /** The web quiz this challenge is played on, matched by slug for app-sent ones. */
    public function playableQuiz(): ?Quiz
    {
        return $this->quiz ?? Quiz::query()->where('slug', $this->slug)->where('is_published', true)->first();
    }

    public function quizName(): string
    {
        return $this->quiz?->title ?? MobileCatalog::find($this->slug)['name'] ?? $this->slug;
    }

    /** "Ada L." — how a member appears to the friends they challenge. */
    public static function displayNameFor(User $user): string
    {
        if ($user->first_name) {
            $last = $user->last_name ? ' '.mb_substr($user->last_name, 0, 1).'.' : '';

            return $user->first_name.$last;
        }

        return $user->name;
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
