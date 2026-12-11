<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The mobile content migration seeded nine sample ideas into the real
 * suggestions table so the board wasn't empty. The board now shows members'
 * own suggestions, so those samples are removed. Only rows with no author
 * account and an exact seeded author + title match are touched; votes on
 * them go with them (cascade).
 */
return new class extends Migration
{
    /**
     * @var list<array{0: string, 1: string, 2: string, 3: string, 4: ?string, 5: int}>
     */
    private array $samples = [
        ['Philip O.', 'Video explanations for failed questions', 'After getting a question wrong, show a short video clip explaining the concept in detail.', 'pending', null, 13],
        ['Matthew L.', 'Dark/Light Theme Toggle', 'Let me switch the whole app between a dark and a light look.', 'pending', null, 11],
        ['Ada N.', 'More instrument sounds', 'Play each chord on guitar or strings as well as piano so I can train my ear on other instruments.', 'pending', null, 9],
        ['Samuel K.', 'Daily practice reminders', 'Send a reminder at a time I choose so I keep my daily streak going.', 'approved', null, 21],
        ['Grace T.', 'Slower playback option', 'Slow down the playback speed for melodic dictation on the harder levels.', 'approved', null, 17],
        ['Daniel B.', 'Live quiz battles with friends', 'Compete live against a friend on the same quiz in real time.', 'declined', "Real-time multiplayer requires significant infrastructure investment beyond our current scope. We'll revisit in a future version.", 8],
        ['Ruth A.', 'Upload my own audio', 'Let me upload my own recordings and quiz myself on them.', 'declined', "We can't check custom recordings for correct answers yet, so results wouldn't be reliable.", 5],
        ['Philip O.', 'Most-confused answers on Progress', 'Show which answers I mix up most so I know what to practise.', 'done', null, 24],
        ['Matthew L.', 'Review my mistakes', 'Replay the questions I got wrong in one short review session.', 'done', null, 19],
    ];

    public function up(): void
    {
        foreach ($this->samples as [$author, $title]) {
            DB::table('suggestions')->whereNull('user_id')->where('author', $author)->where('title', $title)->delete();
        }
    }

    public function down(): void
    {
        $now = now();

        foreach (array_reverse($this->samples) as [$author, $title, $description, $status, $reason, $votes]) {
            DB::table('suggestions')->insert([
                'user_id' => null,
                'author' => $author,
                'title' => $title,
                'description' => $description,
                'status' => $status,
                'reason' => $reason,
                'votes' => $votes,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
