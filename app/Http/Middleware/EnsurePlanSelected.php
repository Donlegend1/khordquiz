<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlanSelected
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Allow administrators unrestricted access.
        if ($user && $user->isAdmin()) {
            return $next($request);
        }

        // Users who have not selected a plan can only access
        // their account and support pages.
        if ($user && $user->plan_choice === null) {
            $allowedRoutes = [
                'account',
                'support',
                'support.requests.show',
                'support.requests.reply',
            ];

            if (! in_array($request->route()?->getName(), $allowedRoutes, true)) {
                return redirect()->route('account')
                    ->with('warning', 'Please select a plan to continue.');
            }
        }

        return $next($request);
    }
}
