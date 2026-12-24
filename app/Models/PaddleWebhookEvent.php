<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A verified Paddle notification (see PaddleWebhookController and
 * App\Services\Billing\PaddleWebhookProcessor).
 */
class PaddleWebhookEvent extends Model
{
    // Failed events are retried this many times in all before they're left for a person to look at.
    public const MAX_ATTEMPTS = 10;

    protected $fillable = ['event_id', 'event_type', 'occurred_at', 'payload', 'processed_at', 'attempts', 'last_error'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'occurred_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }
}
