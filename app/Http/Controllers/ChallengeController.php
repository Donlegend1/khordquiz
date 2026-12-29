<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The web Challenges page: the member's real challenges (the same ones the
 * mobile app lists), grouped by where each one stands.
 */
class ChallengeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $rows = Challenge::query()
            ->where('user_id', $request->user()->id)
            ->with(['results', 'quiz'])
            ->latest('sent_at')
            ->get()
            ->map(function (Challenge $challenge): array {
                $outcome = $challenge->outcome();

                return [
                    'id' => $challenge->id,
                    'status' => $outcome['status'],
                    'opponent' => $outcome['opponent'],
                    'quiz' => $challenge->quizName(),
                    'total' => $challenge->total,
                    'you' => $outcome['you'],
                    'them' => $outcome['them'],
                    'players' => $challenge->mine ? $challenge->results->count() : null,
                    'share_url' => $challenge->mine ? $challenge->shareUrl() : null,
                ];
            });

        return Inertia::render('Member/Challenges', [
            'yourTurn' => $rows->where('status', 'your-turn')->values(),
            'pending' => $rows->where('status', 'waiting')->values(),
            'completed' => $rows->whereIn('status', ['won', 'lost', 'draw', 'played'])->values(),
        ]);
    }

    /**
     * Opening a friend's challenge link adds it to the member's "Your turn"
     * list. Opening it again (or opening your own link) changes nothing.
     */
    public function accept(Request $request, string $token): RedirectResponse
    {
        $challenge = Challenge::query()->where('token', $token)->where('mine', true)->firstOrFail();
        $user = $request->user();

        if ($challenge->user_id === $user->id) {
            return redirect()->route('challenges')->with('success', 'This is your own challenge. Send the link to a friend to play it.');
        }

        $received = Challenge::query()->firstOrCreate(
            ['user_id' => $user->id, 'source_challenge_id' => $challenge->id],
            [
                'mine' => false,
                'slug' => $challenge->slug,
                'quiz_id' => $challenge->quiz_id,
                'total' => $challenge->total,
                'question_sequence' => $challenge->question_sequence,
                'reference_note_sequence' => $challenge->reference_note_sequence,
                'sound' => $challenge->sound,
                'from_name' => $challenge->from_name,
                'from_avatar' => $challenge->from_avatar,
                'from_score' => $challenge->from_score,
                'sent_at' => now(),
            ],
        );

        return redirect()->route('challenges')->with('success', $received->wasRecentlyCreated
            ? 'Challenge accepted. Tap Play now to start.'
            : 'This challenge is already in your list.');
    }
}
