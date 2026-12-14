<?php

namespace App\Models;

// Not implementing MustVerifyEmail yet: MAIL_MAILER is still 'log' (no real
// mail delivery configured), so enforcing verification would lock every
// member — including existing test accounts — out of the app with no way to
// receive the verification link. Revisit once real mail delivery is set up.
use App\Role;
use App\Services\Billing\PaddleGateway;
use App\Services\Billing\StripeGateway;
use App\Support\Locales;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'first_name', 'last_name', 'email', 'password', 'role', 'suspended_at', 'current_streak', 'longest_streak', 'last_practiced_on', 'daily_goal', 'default_instrument', 'country', 'skill_level', 'avatar', 'language', 'terms_accepted_at', 'plan_choice', 'payment_method', 'plan_started_at', 'plan_expires_at', 'kkp_member_id', 'kkp_synced_at', 'kkp_invited_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    // Same three options as the mobile app's Edit Profile skill-level picker.
    public const SKILL_LEVELS = ['Beginner', 'Intermediate', 'Advanced'];

    // Same 10 options as the mobile app's AVATAR_OPTIONS (src/components/avatar.tsx)
    // — kept in sync by hand, same as the instrument/language lists elsewhere.
    public const AVATARS = ['drum-kit', 'piano', 'electric-guitar', 'note', 'headphones', 'metronome', 'saxophone', 'trumpet', 'violin', 'acoustic-guitar', 'microphone'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'suspended_at' => 'datetime',
            'plan_started_at' => 'datetime',
            'plan_expires_at' => 'datetime',
            'kkp_synced_at' => 'datetime',
            'kkp_invited_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'current_streak' => 'integer',
            'longest_streak' => 'integer',
            'last_practiced_on' => 'date',
            'daily_goal' => 'integer',
        ];
    }

    /**
     * The profile-setup step saves an avatar, so a member without one hasn't done it yet.
     */
    public function hasCompletedProfileSetup(): bool
    {
        return $this->avatar !== null;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    // A plan with no expiry date (e.g. Lifetime, or one an admin granted without
    // setting a date) never lapses. One with a date is expired once that date has
    // passed — this only governs the admin-managed plan fields, not real billing.
    public function hasPlanExpired(): bool
    {
        return $this->plan_choice !== null && $this->plan_expires_at !== null && $this->plan_expires_at->isPast();
    }

    // Whether this member can play quizzes on the web: a live subscription (Paddle, Stripe,
    // App Store / Google Play via the mobile app, or a Kingsleykhordpiano
    // membership), or a plan an admin assigned by hand. Admins always can.
    public function hasQuizAccess(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->hasGrantedPlan()) {
            return true;
        }

        return Subscription::forUser($this)->unlocksQuizzes();
    }

    // A plan assigned by an admin (Admin → Users → plan). Signup also writes
    // plan_choice, but only as the plan the member *picked* — admin grants are
    // the ones with plan_started_at set.
    public function hasGrantedPlan(): bool
    {
        return $this->plan_choice !== null && $this->plan_started_at !== null && ! $this->hasPlanExpired();
    }

    /**
     * Emails and other notifications go out in the language picked in Settings.
     */
    public function preferredLocale(): string
    {
        return Locales::codeFor($this->language);
    }

    /**
     * Counts today toward the practice streak (in the app timezone, which the
     * streak alerts use too). Safe to call after every quiz.
     */
    public function recordPractice(): void
    {
        $today = now()->toDateString();
        $last = $this->last_practiced_on?->toDateString();

        if ($last === $today) {
            return;
        }

        $this->current_streak = $last === now()->subDay()->toDateString() ? $this->current_streak + 1 : 1;
        $this->longest_streak = max((int) $this->longest_streak, $this->current_streak);
        $this->last_practiced_on = $today;
        $this->save();
    }

    /**
     * A streak is only still alive if the member practised today or yesterday;
     * current_streak isn't reset until they next practise.
     */
    public function hasLiveStreak(): bool
    {
        return $this->current_streak > 0
            && $this->last_practiced_on !== null
            && $this->last_practiced_on->toDateString() >= now()->subDay()->toDateString();
    }

    public function preferences(): HasOne
    {
        return $this->hasOne(UserPreference::class);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    protected static function booted(): void
    {
        // A deleted account must stop being billed on the web (Paddle, Stripe).
        // App Store / Google Play plans can only be cancelled in the store —
        // the delete screens warn about those.
        static::deleting(function (User $user) {
            $subscription = Subscription::query()->where('user_id', $user->id)->first();
            $stripe = app(StripeGateway::class);
            $paddle = app(PaddleGateway::class);

            if ($subscription?->provider === Subscription::PROVIDER_PADDLE && $subscription->paddle_subscription_id && $subscription->status !== 'expired' && $paddle->isConfigured()) {
                try {
                    $paddle->cancelSubscription($subscription->paddle_subscription_id, 'immediately');
                } catch (\Throwable $e) {
                    Log::error('Could not cancel Paddle billing for a deleted account.', ['user' => $user->id, 'error' => $e->getMessage()]);
                }
            }

            if ($subscription?->provider === Subscription::PROVIDER_STRIPE && $subscription->stripe_subscription_id && $stripe->isConfigured()) {
                try {
                    $stripe->cancelSubscriptionNow($subscription->stripe_subscription_id);
                } catch (\Throwable $e) {
                    Log::error('Could not cancel Stripe billing for a deleted account.', ['user' => $user->id, 'error' => $e->getMessage()]);
                }
            }

            // The notifications table is polymorphic, so no foreign key cascades.
            $user->notifications()->delete();
        });
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function awards(): HasMany
    {
        return $this->hasMany(Award::class);
    }
}
