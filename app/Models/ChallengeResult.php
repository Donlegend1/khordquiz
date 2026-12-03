<?php

namespace App\Models;

use App\Notifications\ChallengeFinished;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChallengeResult extends Model
{
    protected $fillable = ['challenge_id', 'name', 'avatar', 'score'];

    /**
     * A result on a challenge the member sent ("mine") is a friend's score, so
     * the sender hears about it. Results on challenges sent *to* the member
     * are their own score and need no notice.
     */
    protected static function booted(): void
    {
        static::created(function (ChallengeResult $result): void {
            $challenge = $result->challenge;

            if ($challenge?->mine) {
                $challenge->user?->notify(new ChallengeFinished($challenge, $result));
            }
        });
    }

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(Challenge::class);
    }
}
