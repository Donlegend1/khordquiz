<?php

namespace App\Http\Controllers;

use App\Models\Suggestion;
use App\Models\SuggestionVote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The web Suggestions board: the same suggestions (and the same voting rules)
 * the mobile app reads from the API.
 */
class SuggestionController extends Controller
{
    public function index(Request $request): Response
    {
        $userId = $request->user()->id;

        return Inertia::render('Member/Suggestions', [
            'suggestions' => Suggestion::query()
                ->withExists(['votes as voted' => fn ($query) => $query->where('user_id', $userId)])
                ->latest('id')
                ->get()
                ->map(fn (Suggestion $suggestion): array => $suggestion->toApi((bool) $suggestion->voted)),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:1000'],
        ]);

        $user = $request->user();
        $suggestion = Suggestion::query()->create([
            'user_id' => $user->id,
            'author' => $user->name,
            'title' => $data['title'],
            'description' => $data['description'],
            'status' => 'pending',
            'votes' => 1,
        ]);
        SuggestionVote::query()->create(['suggestion_id' => $suggestion->id, 'user_id' => $user->id]);

        return back()->with('success', __('Suggestion submitted.'));
    }

    /**
     * Toggles the member's vote. Only ideas still pending review take votes.
     */
    public function vote(Request $request, Suggestion $suggestion): RedirectResponse
    {
        abort_unless($suggestion->status === 'pending', 422);

        $vote = SuggestionVote::query()->where('suggestion_id', $suggestion->id)->where('user_id', $request->user()->id);

        if ($vote->exists()) {
            $vote->delete();
            $suggestion->decrement('votes');
        } else {
            SuggestionVote::query()->create(['suggestion_id' => $suggestion->id, 'user_id' => $request->user()->id]);
            $suggestion->increment('votes');
        }

        return back();
    }
}
