<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Support\MobileCatalog;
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
            ->with('results')
            ->latest('sent_at')
            ->get()
            ->map(function (Challenge $challenge): array {
                $outcome = $challenge->outcome();

                return [
                    'id' => $challenge->id,
                    'status' => $outcome['status'],
                    'opponent' => $outcome['opponent'],
                    'quiz' => MobileCatalog::find($challenge->slug)['name'] ?? $challenge->slug,
                    'total' => $challenge->total,
                    'you' => $outcome['you'],
                    'them' => $outcome['them'],
                    'players' => $challenge->mine ? $challenge->results->count() : null,
                ];
            });

        return Inertia::render('Member/Challenges', [
            'yourTurn' => $rows->where('status', 'your-turn')->values(),
            'pending' => $rows->where('status', 'waiting')->values(),
            'completed' => $rows->whereIn('status', ['won', 'lost', 'draw', 'played'])->values(),
        ]);
    }
}
