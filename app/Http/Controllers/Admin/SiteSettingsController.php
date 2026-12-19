<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SiteSettingsController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/SiteSettings', [
            'appsAvailable' => Setting::appsAvailable(),
            'signupsOpen' => Setting::signupsOpen(),
        ]);
    }

    /**
     * Each switch on the page sends only its own field, so either may be missing.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'apps_available' => ['required_without:signups_open', 'boolean'],
            'signups_open' => ['required_without:apps_available', 'boolean'],
        ]);

        $messages = [];

        if (array_key_exists('apps_available', $data)) {
            Setting::put(Setting::APPS_AVAILABLE, $data['apps_available'] ? '1' : '0');
            $messages[] = $data['apps_available']
                ? 'The home page now shows the App Store and Google Play download buttons.'
                : 'The home page now shows the apps as coming soon.';
        }

        if (array_key_exists('signups_open', $data)) {
            Setting::put(Setting::SIGNUPS_OPEN, $data['signups_open'] ? '1' : '0');
            $messages[] = $data['signups_open']
                ? 'Sign-ups are open: new visitors can create an account again.'
                : 'Sign-ups are closed: new visitors can no longer create an account.';
        }

        return back()->with('success', implode(' ', $messages));
    }
}
