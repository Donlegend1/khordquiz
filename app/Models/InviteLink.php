<?php

namespace App\Models;

use Database\Factories\InviteLinkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A shareable sign-up link made in Admin → Invite links. Members who register
 * through an active link get a free plan for `months` months, stored in the same
 * admin-granted plan fields as Admin → Users → plan (see User::hasGrantedPlan()).
 * A link that's switched off still lets people register — it just grants nothing.
 */
class InviteLink extends Model
{
    /** @use HasFactory<InviteLinkFactory> */
    use HasFactory;

    /** Session key holding the code of the invite link a guest arrived through. */
    public const SESSION_KEY = 'invite_link_code';

    public const MAX_MONTHS = 120;

    protected $fillable = ['name', 'code', 'months', 'is_active'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'months' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function generateCode(): string
    {
        do {
            $code = Str::lower(Str::random(10));
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    /**
     * Members who received free months through this link.
     */
    public function members(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Gives a newly registered member this link's free months, if the link is
     * switched on. Returns whether anything was granted.
     */
    public function grantTo(User $user): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $user->forceFill([
            'plan_choice' => 'monthly',
            'plan_started_at' => now(),
            'plan_expires_at' => now()->addMonthsNoOverflow($this->months),
            'invite_link_id' => $this->id,
        ])->save();

        return true;
    }
}
