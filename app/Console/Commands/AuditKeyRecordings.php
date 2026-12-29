<?php

namespace App\Console\Commands;

use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Support\KeyRecordings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class AuditKeyRecordings extends Command
{
    protected $signature = 'quiz:audit-key-recordings';

    protected $description = 'Count the playable original recordings behind Find the Key #1 and #2, and flag pools too small for a full attempt';

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $rows = [];
        $tooSmall = false;
        $unmapped = collect();

        foreach (Quiz::query()->whereIn('title', KeyRecordings::QUIZ_TITLES)->orderBy('title')->get() as $quiz) {
            $questions = $quiz->questions()->get(['id', 'audio_path', 'sound', 'source_recording']);
            $unmapped = $unmapped->concat($questions->whereNull('source_recording'));
            $missing = $questions->reject(fn (QuizQuestion $question) => $question->audio_path && $disk->exists($question->audio_path))->pluck('id');

            foreach ($questions->groupBy(fn (QuizQuestion $question) => $question->sound ?? 'No category')->sortKeys()->put('All', $questions) as $sound => $pool) {
                $originals = $pool->whereNotNull('source_recording')->whereNotIn('id', $missing)->unique('source_recording')->count();
                $enough = $originals * KeyRecordings::MAX_PLAYS >= $quiz->question_count;
                $tooSmall = $tooSmall || ! $enough;
                $rows[] = [
                    $quiz->title,
                    $sound,
                    $originals,
                    $pool->count(),
                    $pool->whereNull('source_recording')->count(),
                    $pool->whereIn('id', $missing)->count(),
                    $enough ? 'OK' : "Too few for {$quiz->question_count} questions",
                ];
            }
        }

        $this->table(['Quiz', 'Sound', 'Playable originals', 'Clips', 'Unknown original', 'Missing file', 'Status'], $rows);

        foreach ($unmapped as $question) {
            $this->warn("Question {$question->id} has no known original recording and is never played: {$question->audio_path}");
        }

        return $tooSmall ? self::FAILURE : self::SUCCESS;
    }
}
