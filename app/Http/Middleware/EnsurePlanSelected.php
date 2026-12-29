<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A member without a live plan (trial, paid, admin-granted or a
 * Kingsleykhordpiano membership — see User::hasQuizAccess()) can only reach
 * their account, support, and the pages needed to pick and pay for a plan.
 * plan_choice alone isn't enough: signup saves it before checkout is finished.
 */
class EnsurePlanSelected
{
    private const ALLOWED_ROUTES = [
        // Account.
        'account', 'account.*', 'profile.*', 'password.update', 'password.confirm', 'logout',
        // Support.
        'support', 'support.*', 'support-email', 'support-email.*', 'help-center',
        // Picking and paying for a plan, and the signup steps around it.
        'subscription', 'billing.*', 'profile-setup.*', 'verification.*',
        // Public pages.
        'home', 'about', 'contact', 'contact.store', 'privacy', 'terms',
    ];

    // An account page whose route has no name.
    private const ALLOWED_PATHS = ['confirm-password'];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $request->routeIs(self::ALLOWED_ROUTES) || $request->is(self::ALLOWED_PATHS) || $user->hasQuizAccess()) {
            return $next($request);
        }

        // The Account page tells them they have no plan and links to the plans.
        return redirect()->route('account');
    }
}
