<?php

namespace App\Support;

use App\Models\QuizQuestion;
use Illuminate\Support\Collection;

/**
 * Find the Key #1 and #2 play transposed copies of a small set of original
 * recordings. This picks an attempt's questions by original recording, so the
 * same song in two keys counts as two plays of one recording.
 */
class KeyRecordings
{
    public const QUIZ_TITLES = ['Find the Key #1', 'Find the Key #2'];

    public const ATTEMPT_LENGTH = 25;

    public const MAX_PLAYS = 3;

    /**
     * The original recording behind a file named <recording>_<key>_major, or
     * null when the name doesn't follow that pattern or its key isn't $answer.
     */
    public static function sourceFromFilename(string $filename, string $answer): ?string
    {
        $matched = preg_match('/^(.+)_([A-G][b#]?)_major$/', pathinfo($filename, PATHINFO_FILENAME), $parts);

        return $matched && in_array($parts[2], explode('/', $answer), true) ? strtolower($parts[1]) : null;
    }

    /**
     * Draws $length question ids. Every recording is used once before any is
     * used again, never twice in a row, and never more than MAX_PLAYS times;
     * a repeat takes a key the recording hasn't been heard in where one exists.
     *
     * Returns fewer than $length ids when the pool can't fill it within those
     * rules. Questions with no known source recording are never drawn, because
     * their repeats couldn't be counted.
     *
     * @param  Collection<int, QuizQuestion>  $pool
     * @param  Collection<int, QuizQuestion>  $played  questions already in the attempt, in order
     * @return list<int>
     */
    public static function draw(Collection $pool, int $length, Collection $played = new Collection): array
    {
        $variants = $pool->whereNotNull('source_recording')->groupBy('source_recording');
        $plays = $played->whereNotNull('source_recording')->groupBy('source_recording')->map->values()->all();
        $previous = $played->last()?->source_recording;
        $sequence = [];

        while (count($sequence) < $length) {
            $playCounts = $variants->keys()
                ->reject(fn (string $source) => $source === $previous)
                ->mapWithKeys(fn (string $source) => [$source => count($plays[$source] ?? [])])
                ->filter(fn (int $count) => $count < self::MAX_PLAYS);

            if ($playCounts->isEmpty()) {
                break;
            }

            $source = $playCounts->filter(fn (int $count) => $count === $playCounts->min())->keys()->random();
            $heard = collect($plays[$source] ?? []);
            $unheard = $variants[$source]->whereNotIn('answer', $heard->pluck('answer'));
            $question = ($unheard->isNotEmpty() ? $unheard : $variants[$source])->random();

            $plays[$source] = $heard->push($question);
            $sequence[] = $question->id;
            $previous = $source;
        }

        return $sequence;
    }
}
