<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\InviteLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The shareable URL from Admin → Invite links. Remembers which link the guest
 * came through, then sends them to the normal registration form, which grants
 * the link's free months when the account is created.
 */
class InviteLinkRedirectController extends Controller
{
    public function __invoke(Request $request, string $code): RedirectResponse
    {
        $inviteLink = InviteLink::query()->where('code', $code)->first();

        if ($inviteLink) {
            $request->session()->put(InviteLink::SESSION_KEY, $inviteLink->code);
        }

        return redirect()->route('register');
    }
}
