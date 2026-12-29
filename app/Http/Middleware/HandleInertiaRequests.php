<?php

namespace App\Http\Middleware;

use App\Models\QuestionReport;
use App\Models\SupportMessage;
use App\Models\UserPreference;
use App\Support\Locales;
use App\Support\Seo\PublicPages;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            // The member's language: `locale` for formatting, `translations` for the
            // useTrans() hook (resources/js/lib/i18n.js). Keys are the English copy.
            'locale' => app()->getLocale(),
            'translations' => fn () => Locales::translations(app()->getLocale()),
            // Title, description and share tags of a public page; null on every other page.
            'seo' => fn () => PublicPages::metadata($request->route()?->getName()),
            'flash' => [
                'success' => $request->session()->get('success'),
            ],
            'questionReportReasons' => QuestionReport::REASONS,
            // Theme, notation, sound effects and haptics — applied by AppShell and the quiz screens.
            'preferences' => fn () => $request->user() ? UserPreference::forUser($request->user())->toClient() : null,
            // Badge count on the Notifications nav item.
            'unreadNotifications' => fn () => $request->user()?->unreadNotifications()->count() ?? 0,
            // Badge on the admin Support inbox: requests waiting on the team.
            'openSupportRequests' => fn () => $request->user()?->isAdmin() ? SupportMessage::query()->where('status', SupportMessage::STATUS_OPEN)->count() : 0,
        ];
    }
}
