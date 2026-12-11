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
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'apps_available' => ['required', 'boolean'],
        ]);

        Setting::put(Setting::APPS_AVAILABLE, $data['apps_available'] ? '1' : '0');

        return back()->with('success', $data['apps_available']
            ? 'The home page now shows the App Store and Google Play download buttons.'
            : 'The home page now shows the apps as coming soon.');
    }
}
