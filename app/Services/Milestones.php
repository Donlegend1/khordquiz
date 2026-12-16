<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizCompletion;
use App\Models\QuizSession;
use App\Models\User;
use App\Notifications\MilestoneReached;
use App\Support\MobileCatalog;
use Illuminate\Support\Str;

/**
 * Celebrates progress after a quiz is finished, on the web or in the app:
 *
 * - First quiz finished (unlocks "First Steps")
 * - 7-, 14- and 30-day streaks (unlock "Week Warrior", "Consistent Player", "Monthly Master")
 * - The other achievements: "Sharp Ear" (10 right in a row) and "Perfect Harmony" (first 100%)
 * - A category completed (every quiz in it finished)
 * - The member's skill-level path completed, which unlocks the next level
 *
 * Each milestone has a stable key and is only ever notified once. Category and
 * path milestones only fire on the quiz that actually completes them, so
 * members who finished them before this existed aren't flooded later.
 */
class Milestones
{
    /** @var array<int, array{key: string, achievement: string}> */
    public const STREAKS = [
        7 => ['key' => 'streak-7', 'achievement' => 'Week Warrior'],
        14 => ['key' => 'streak-14', 'achievement' => 'Consistent Player'],
        30 => ['key' => 'streak-30', 'achievement' => 'Monthly Master'],
    ];

    public const SHARP_EAR_RUN = 10;

    /**
     * A web quiz has just been finished and archived as $session.
     */
    public function webQuizFinished(QuizAttempt $attempt, QuizSession $session): void
    {
        $user = $attempt->user;
        $quiz = $attempt->quiz;
        $results = $attempt->answers()->orderBy('position')->pluck('correct')->map(fn ($correct) => (bool) $correct)->all();

        $this->quizFinished($user, $quiz->title, $session->correct, $session->total, $results, $attempt);

        $isFirstCompletion = QuizSession::query()->where('user_id', $user->id)->where('slug', $quiz->slug)->count() === 1;
        if (! $isFirstCompletion) {
            return;
        }

        $published = Quiz::query()->where('is_published', true);
        $level = $this->skillLevel($user);

        $this->completionMilestones(
            user: $user,
            slug: $quiz->slug,
            category: $quiz->category,
            categorySlugs: (clone $published)->where('category', $quiz->category)->pluck('slug')->all(),
            level: $level,
            pathSlugs: (clone $published)->where('difficulty', $level)->pluck('slug')->all(),
            categoryUrl: in_array($quiz->category, Quiz::CATEGORIES, true) ? route('quiz.category', Str::slug($quiz->category), false) : null,
        );
    }

    /**
     * A quiz from the mobile app's catalog has just been saved.
     *
     * @param  array{category: string, name: string, slug: string}  $quiz
     * @param  list<bool>  $results  Each answer's correctness, in order (may be empty).
     */
    public function appQuizFinished(User $user, array $quiz, int $correct, int $total, array $results, bool $newlyCompleted): void
    {
        if ($results === [] && $correct === $total) {
            $results = array_fill(0, $total, true);
        }

        $this->quizFinished($user, $quiz['name'], $correct, $total, $results);

        if (! $newlyCompleted) {
            return;
        }

        $level = $this->skillLevel($user);

        $this->completionMilestones(
            user: $user,
            slug: $quiz['slug'],
            category: $quiz['category'],
            categorySlugs: array_column(MobileCatalog::quizzes($quiz['category']), 'slug'),
            level: $level,
            pathSlugs: array_column(MobileCatalog::learningPath($level, [])['remaining'], 'slug'),
            categoryUrl: null,
        );
    }

    /**
     * @param  list<bool>  $results
     */
    private function quizFinished(User $user, string $quizTitle, int $correct, int $total, array $results, ?QuizAttempt $currentAttempt = null): void
    {
        $sessions = QuizSession::query()->where('user_id', $user->id)->where('total', '>', 0);
        $otherCompletedAttempts = QuizAttempt::query()
            ->where('user_id', $user->id)
            ->where('status', QuizAttempt::STATUS_COMPLETED)
            ->when($currentAttempt, fn ($query) => $query->whereKeyNot($currentAttempt->id));

        if ((clone $sessions)->count() === 1 && ! $otherCompletedAttempts->exists()) {
            $this->notifyOnce($user, 'first-quiz', 'First quiz finished!', 'You finished :quiz and unlocked First Steps. Great start!', ['quiz' => $quizTitle]);
        }

        $streak = self::STREAKS[$user->current_streak] ?? null;
        if ($streak !== null && $user->last_practiced_on?->isToday()) {
            $this->notifyOnce($user, $streak['key'], ':days-day streak!', 'You’ve practised :days days in a row and unlocked :achievement.', [
                'days' => $user->current_streak,
                'achievement' => $streak['achievement'],
            ]);
        }

        if ($total > 0 && $correct === $total && (clone $sessions)->whereColumn('correct', 'total')->count() === 1) {
            $this->notifyOnce($user, 'achievement:perfect-harmony', 'Achievement unlocked: :achievement', 'You scored 100% on a quiz for the first time.', ['achievement' => 'Perfect Harmony']);
        }

        if ($this->longestCorrectRun($results) >= self::SHARP_EAR_RUN) {
            $this->notifyOnce($user, 'achievement:sharp-ear', 'Achievement unlocked: :achievement', 'You answered :count questions in a row correctly.', ['achievement' => 'Sharp Ear', 'count' => self::SHARP_EAR_RUN]);
        }
    }

    /**
     * Runs only when $slug was just finished for the first time.
     *
     * @param  list<string>  $categorySlugs
     * @param  list<string>  $pathSlugs
     */
    private function completionMilestones(User $user, string $slug, string $category, array $categorySlugs, string $level, array $pathSlugs, ?string $categoryUrl): void
    {
        $completed = array_flip($this->completedSlugs($user));
        $allDone = fn (array $slugs): bool => $slugs !== [] && array_diff($slugs, array_keys($completed)) === [];

        if (in_array($slug, $categorySlugs, true) && $allDone($categorySlugs)) {
            $this->notifyOnce($user, 'category:'.$category, ':category complete', 'You’ve finished every quiz in :category. Nicely done!', ['category' => $category], $categoryUrl);
        }

        if (! in_array($slug, $pathSlugs, true) || ! $allDone($pathSlugs)) {
            return;
        }

        $this->notifyOnce($user, 'path:'.$level, ':level path complete', 'You’ve finished every quiz on the :level path.', ['level' => $level], route('progress', [], false));

        $nextLevel = MobileCatalog::LEVELS[array_search($level, MobileCatalog::LEVELS, true) + 1] ?? null;
        if ($nextLevel !== null) {
            $this->notifyOnce($user, 'level:'.$nextLevel, ':level level unlocked', 'You’re ready for :level quizzes. Switch your skill level in Settings to start that path.', ['level' => $nextLevel], route('settings', [], false));
        }
    }

    /**
     * Quizzes finished on either platform: the app's completion marks plus
     * every web quiz with a completed attempt.
     *
     * @return list<string>
     */
    private function completedSlugs(User $user): array
    {
        $web = Quiz::query()
            ->whereIn('id', QuizAttempt::query()->where('user_id', $user->id)->where('status', QuizAttempt::STATUS_COMPLETED)->select('quiz_id'))
            ->pluck('slug');

        return QuizCompletion::query()->where('user_id', $user->id)->pluck('slug')->merge($web)->unique()->values()->all();
    }

    private function skillLevel(User $user): string
    {
        return in_array($user->skill_level, MobileCatalog::LEVELS, true) ? $user->skill_level : MobileCatalog::LEVELS[0];
    }

    /**
     * @param  list<bool>  $results
     */
    private function longestCorrectRun(array $results): int
    {
        $best = 0;
        $run = 0;

        foreach ($results as $correct) {
            $run = $correct ? $run + 1 : 0;
            $best = max($best, $run);
        }

        return $best;
    }

    /**
     * @param  array<string, string|int>  $params
     */
    private function notifyOnce(User $user, string $milestone, string $title, string $body, array $params = [], ?string $url = null): void
    {
        $alreadySent = $user->notifications()
            ->where('type', MilestoneReached::class)
            ->where('data->milestone', $milestone)
            ->exists();

        if (! $alreadySent) {
            $user->notify(new MilestoneReached($milestone, $title, $body, $params, $url));
        }
    }
}
