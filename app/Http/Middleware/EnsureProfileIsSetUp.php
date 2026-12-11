<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends a member who hasn't finished the "Set up your profile" step (avatar,
 * skill level, language, instrument) there before any member page — the first
 * time they sign in, however they got their account.
 */
class EnsureProfileIsSetUp
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isAdmin() && ! $user->hasCompletedProfileSetup()) {
            return redirect()->route('profile-setup.edit');
        }

        return $next($request);
    }
}
