<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\InviteLink;
use App\Models\Setting;
use App\Models\User;
use App\Role;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(Request $request): Response
    {
        $inviteLink = $this->inviteLinkFromSession($request);

        if (! $this->canRegister($inviteLink)) {
            return Inertia::render('Auth/SignupsClosed');
        }

        return Inertia::render('Auth/Register', [
            // Only an active link is worth announcing — a switched-off one grants nothing.
            'invite' => $inviteLink?->is_active ? ['months' => $inviteLink->months] : null,
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $inviteLink = $this->inviteLinkFromSession($request);

        // Back to the form, which explains that sign-ups are closed.
        if (! $this->canRegister($inviteLink)) {
            return redirect()->route('register');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'terms' => ['accepted'],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => Role::Member,
            'terms_accepted_at' => now(),
        ]);

        $inviteLink?->grantTo($user);
        $request->session()->forget(InviteLink::SESSION_KEY);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }

    /**
     * With sign-ups closed (Admin → Site settings), only guests holding an active
     * invite link can still create an account: those links are handed out on purpose.
     */
    private function canRegister(?InviteLink $inviteLink): bool
    {
        return Setting::signupsOpen() || (bool) $inviteLink?->is_active;
    }

    /**
     * The invite link the guest arrived through (see InviteLinkRedirectController), if any.
     */
    private function inviteLinkFromSession(Request $request): ?InviteLink
    {
        $code = $request->session()->get(InviteLink::SESSION_KEY);

        return $code ? InviteLink::query()->where('code', $code)->first() : null;
    }
}
