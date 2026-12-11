<?php

namespace App\Services;

use App\Models\QuizAttempt;
use App\Role;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Real figures for the admin overview, computed from members and their quiz
 * activity over a period. Answers come from quiz_answers (which mirrors web
 * answers too); completed runs merge archived sessions with completed
 * attempts, the same way a member's own history does.
 */
class AdminAnalytics
{
    public const RANGES = ['7', '30', '90', 'custom'];

    public const AUDIENCE_LIMIT = 50;

    private const RETURN_WINDOW_DAYS = 7;

    public function __construct(public readonly Carbon $from, public readonly Carbon $to) {}

    /**
     * A period ending now, or a custom inclusive date range. An unusable custom
     * range falls back to the last 30 days.
     */
    public static function forRange(string $range, ?string $start = null, ?string $end = null): self
    {
        if ($range === 'custom' && $start && $end) {
            try {
                $from = Carbon::parse($start)->startOfDay();
                $to = Carbon::parse($end)->addDay()->startOfDay();
                if ($from < $to) {
                    return new self($from, min($to, now()->addDay()->startOfDay()));
                }
            } catch (\Throwable) {
                // Fall through to the default period.
            }
        }

        $days = in_array($range, ['7', '30', '90'], true) ? (int) $range : 30;

        return new self(now()->subDays($days)->startOfMinute(), now());
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        $length = $this->from->diffInSeconds($this->to);
        $previousFrom = $this->from->copy()->subSeconds($length);

        $newMembers = $this->members()->where('created_at', '>=', $this->from)->where('created_at', '<', $this->to);
        $signups = (clone $newMembers)->count();
        $previousSignups = $this->members()->where('created_at', '>=', $previousFrom)->where('created_at', '<', $this->from)->count();

        $answeredFirst = (clone $newMembers)->whereExists(fn (Builder $query) => $query->select(DB::raw(1))->from('quiz_answers')->whereColumn('quiz_answers.user_id', 'users.id'))->count();
        $completedFirst = (clone $newMembers)->where(fn (Builder $query) => $query
            ->whereExists(fn (Builder $sessions) => $sessions->select(DB::raw(1))->from('quiz_sessions')
                ->whereColumn('quiz_sessions.user_id', 'users.id')->where('quiz_sessions.total', '>', 0))
            ->orWhereExists(fn (Builder $attempts) => $attempts->select(DB::raw(1))->from('quiz_attempts')
                ->whereColumn('quiz_attempts.user_id', 'users.id')->where('quiz_attempts.status', QuizAttempt::STATUS_COMPLETED)))
            ->count();

        return [
            'signups' => $signups,
            'signupChange' => $previousSignups > 0 ? (int) round(($signups - $previousSignups) / $previousSignups * 100) : null,
            'activeLearners' => DB::table('quiz_answers')->where('answered_at', '>=', $this->from)->where('answered_at', '<', $this->to)->distinct()->count('user_id'),
            'answeredFirst' => $answeredFirst,
            'completedFirst' => $completedFirst,
            'returned' => $this->returnedWithinAWeek(),
            'signupSeries' => $this->signupSeries(),
            'signupBucket' => $this->bucketDays() === 7 ? 'week' : 'day',
            'countries' => $this->countries(),
            'countryMissing' => $this->members()->where(fn ($query) => $query->whereNull('country')->orWhere('country', ''))->count(),
            'languages' => $this->languages(),
            'categories' => $this->popularCategories(),
        ];
    }

    /**
     * Members matching the audience filters, most recently joined first.
     *
     * @param  array{country?: ?string, language?: ?string, level?: ?string, inactive?: ?string, joined?: ?string}  $filters
     * @return array{total: int, members: Collection<int, array<string, mixed>>, options: array<string, list<string>>}
     */
    public static function audience(array $filters): array
    {
        $query = self::withLanguage(self::members());
        $columns = ['users.id', 'users.name', 'users.email', 'users.country', 'users.skill_level', 'users.last_practiced_on', 'users.created_at'];

        if (! empty($filters['country'])) {
            $query->where('users.country', $filters['country']);
        }
        if (! empty($filters['language'])) {
            $query->whereRaw(self::LANGUAGE_SQL.' = ?', [$filters['language']]);
        }
        if (! empty($filters['level'])) {
            $query->where('users.skill_level', $filters['level']);
        }
        if (! empty($filters['inactive']) && ctype_digit((string) $filters['inactive'])) {
            $cutoff = now()->subDays((int) $filters['inactive'])->toDateString();
            $query->where(fn ($inner) => $inner->whereNull('users.last_practiced_on')->orWhere('users.last_practiced_on', '<=', $cutoff));
        }
        if (! empty($filters['joined'])) {
            try {
                $query->where('users.created_at', '>=', Carbon::parse($filters['joined'])->startOfDay());
            } catch (\Throwable) {
                // An unreadable date just doesn't filter.
            }
        }

        $total = (clone $query)->count();
        $members = $query->select($columns)
            ->selectRaw(self::LANGUAGE_SQL.' as member_language')
            ->orderByDesc('users.created_at')
            ->limit(self::AUDIENCE_LIMIT)
            ->get()
            ->map(fn (object $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'country' => $member->country,
                'language' => $member->member_language,
                'level' => $member->skill_level,
                'last_practiced_on' => $member->last_practiced_on,
                'joined' => Carbon::parse($member->created_at)->toDateString(),
            ]);

        $options = [
            'country' => self::members()->whereNotNull('country')->where('country', '!=', '')->distinct()->orderBy('country')->pluck('country')->all(),
            'language' => self::withLanguage(self::members())->selectRaw(self::LANGUAGE_SQL.' as member_language')->distinct()->orderBy('member_language')->pluck('member_language')->all(),
            'level' => self::members()->whereNotNull('skill_level')->where('skill_level', '!=', '')->distinct()->orderBy('skill_level')->pluck('skill_level')->all(),
        ];

        return ['total' => $total, 'members' => $members, 'options' => $options];
    }

    /**
     * Members' chosen language: their account language, else the one saved in
     * their preferences, else the app default (English).
     */
    private const LANGUAGE_SQL = "COALESCE(NULLIF(users.language, ''), NULLIF(user_preferences.language, ''), 'English')";

    private static function members(): Builder
    {
        return DB::table('users')->where('users.role', Role::Member->value);
    }

    /**
     * Joins each member's preferences, which LANGUAGE_SQL reads from.
     */
    private static function withLanguage(Builder $query): Builder
    {
        return $query->leftJoin('user_preferences', 'user_preferences.user_id', '=', 'users.id');
    }

    /**
     * New members (joined in the period, at least a week ago) who practised
     * again between their first day and the end of their first week.
     *
     * @return array{eligible: int, returned: int}
     */
    private function returnedWithinAWeek(): array
    {
        $eligible = $this->members()
            ->where('created_at', '>=', $this->from)
            ->where('created_at', '<', min($this->to, now()->subDays(self::RETURN_WINDOW_DAYS)))
            ->get(['id', 'created_at']);

        if ($eligible->isEmpty()) {
            return ['eligible' => 0, 'returned' => 0];
        }

        $answerTimes = DB::table('quiz_answers')
            ->whereIn('user_id', $eligible->pluck('id'))
            ->where('answered_at', '>=', $this->from->copy()->addDay())
            ->get(['user_id', 'answered_at'])
            ->groupBy('user_id');

        $returned = $eligible->filter(function (object $member) use ($answerTimes): bool {
            $joined = Carbon::parse($member->created_at);
            $windowStart = $joined->copy()->addDay();
            $windowEnd = $joined->copy()->addDays(self::RETURN_WINDOW_DAYS);

            return collect($answerTimes->get($member->id, []))->contains(function (object $answer) use ($windowStart, $windowEnd): bool {
                $answered = Carbon::parse($answer->answered_at);

                return $answered >= $windowStart && $answered < $windowEnd;
            });
        })->count();

        return ['eligible' => $eligible->count(), 'returned' => $returned];
    }

    /**
     * Signups per day (or per week for periods longer than a month).
     *
     * @return list<array{label: string, value: int}>
     */
    private function signupSeries(): array
    {
        $bucketDays = $this->bucketDays();
        $start = $this->from->copy()->startOfDay();

        $buckets = [];
        for ($cursor = $start->copy(); $cursor < $this->to; $cursor->addDays($bucketDays)) {
            $buckets[] = ['label' => $cursor->toDateString(), 'value' => 0];
        }

        $this->members()->where('created_at', '>=', $this->from)->where('created_at', '<', $this->to)
            ->pluck('created_at')
            ->each(function (string $createdAt) use (&$buckets, $start, $bucketDays): void {
                $index = intdiv((int) $start->diffInDays(Carbon::parse($createdAt)), $bucketDays);
                if (isset($buckets[$index])) {
                    $buckets[$index]['value']++;
                }
            });

        return $buckets;
    }

    private function bucketDays(): int
    {
        return (int) ceil($this->from->diffInDays($this->to)) > 31 ? 7 : 1;
    }

    /**
     * @return list<array{label: string, value: int}>
     */
    private function countries(): array
    {
        return $this->members()
            ->whereNotNull('country')->where('country', '!=', '')
            ->selectRaw('country as label, count(*) as value')
            ->groupBy('country')->orderByDesc('value')->limit(6)
            ->get()
            ->map(fn (object $row): array => ['label' => $row->label, 'value' => (int) $row->value])
            ->all();
    }

    /**
     * @return list<array{label: string, value: int}>
     */
    private function languages(): array
    {
        return $this->members()
            ->leftJoin('user_preferences', 'user_preferences.user_id', '=', 'users.id')
            ->selectRaw(self::LANGUAGE_SQL.' as label, count(*) as value')
            ->groupByRaw(self::LANGUAGE_SQL)->orderByDesc('value')->limit(6)
            ->get()
            ->map(fn (object $row): array => ['label' => $row->label, 'value' => (int) $row->value])
            ->all();
    }

    /**
     * Categories by distinct learners who completed a run in the period, with
     * the number of completed runs (retries included).
     *
     * @return list<array{category: string, learners: int, completed: int}>
     */
    private function popularCategories(): array
    {
        return DB::query()->fromSub($this->completedRuns(), 'runs')
            ->selectRaw('category, count(distinct user_id) as learners, count(*) as completed')
            ->groupBy('category')->orderByDesc('learners')->orderByDesc('completed')->limit(8)
            ->get()
            ->map(fn (object $row): array => ['category' => $row->category, 'learners' => (int) $row->learners, 'completed' => (int) $row->completed])
            ->all();
    }

    /**
     * Every completed run in the period: archived sessions, plus completed
     * attempts that weren't also archived as a session.
     */
    private function completedRuns(): Builder
    {
        $sessions = DB::table('quiz_sessions as qs')
            ->join('quizzes as q', 'q.slug', '=', 'qs.slug')
            ->where('qs.total', '>', 0)
            ->where('qs.played_at', '>=', $this->from)->where('qs.played_at', '<', $this->to)
            ->select(['qs.user_id', 'q.category']);

        $attempts = DB::table('quiz_attempts as qa')
            ->join('quizzes as q', 'q.id', '=', 'qa.quiz_id')
            ->where('qa.status', QuizAttempt::STATUS_COMPLETED)
            ->whereRaw('COALESCE(qa.completed_at, qa.last_played_at) >= ?', [$this->from])
            ->whereRaw('COALESCE(qa.completed_at, qa.last_played_at) < ?', [$this->to])
            ->whereNotExists(fn (Builder $query) => $query->select(DB::raw(1))->from('quiz_sessions as qs2')
                ->whereColumn('qs2.user_id', 'qa.user_id')
                ->whereColumn('qs2.slug', 'q.slug')
                ->whereColumn('qs2.played_at', DB::raw('COALESCE(qa.completed_at, qa.last_played_at)')))
            ->select(['qa.user_id', 'q.category']);

        return $sessions->unionAll($attempts);
    }
}
