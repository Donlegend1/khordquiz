<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InviteLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InviteLinkController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/InviteLinks/Index', [
            'links' => InviteLink::query()
                ->withCount('members')
                ->latest('id')
                ->get()
                ->map(fn (InviteLink $link) => [
                    'id' => $link->id,
                    'name' => $link->name,
                    'months' => $link->months,
                    'is_active' => $link->is_active,
                    'url' => route('invite.show', $link->code),
                    'members_count' => $link->members_count,
                    'created_at' => $link->created_at->toFormattedDateString(),
                ]),
            'maxMonths' => InviteLink::MAX_MONTHS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        InviteLink::create($data + ['code' => InviteLink::generateCode(), 'is_active' => true]);

        return back()->with('success', 'Invite link created. Copy it and share it with new members.');
    }

    public function update(Request $request, InviteLink $inviteLink): RedirectResponse
    {
        $inviteLink->update($this->validated($request));

        return back()->with('success', 'Invite link updated.');
    }

    public function toggle(InviteLink $inviteLink): RedirectResponse
    {
        $inviteLink->update(['is_active' => ! $inviteLink->is_active]);

        return back()->with('success', $inviteLink->is_active
            ? 'Invite link switched on. New sign-ups through it get free months.'
            : 'Invite link switched off. People can still sign up through it, but get no free months.');
    }

    public function destroy(InviteLink $inviteLink): RedirectResponse
    {
        $inviteLink->delete();

        return back()->with('success', 'Invite link deleted.');
    }

    /**
     * @return array{name: string, months: int}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'months' => ['required', 'integer', 'min:1', 'max:'.InviteLink::MAX_MONTHS],
        ]);
    }
}
