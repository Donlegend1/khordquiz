<?php

namespace App\Support\Seo;

use App\Models\Setting;
use App\Support\Plans;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * The pages search engines may index, keyed by route name. Metadata, canonical
 * URLs, the sitemap, structured data and the noindex rule all read this list, so
 * any page that isn't here is kept out of search results.
 */
class PublicPages
{
    /**
     * @return array<string, array{path: string, title: string, description: string, breadcrumb: string|null, schema: string, sitemap: bool, updated: string|null}>
     */
    public static function all(): array
    {
        // While sign-ups are closed that page only says so, which isn't worth indexing.
        return Arr::except(self::definitions(), Setting::signupsOpen() ? [] : ['signup']);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(?string $routeName): ?array
    {
        if ($routeName === 'signup' && ! Setting::signupsOpen()) {
            return null;
        }

        return self::definitions()[$routeName ?? ''] ?? null;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function definitions(): array
    {
        $trialDays = Plans::TRIAL_DAYS;

        return [
            'home' => [
                'path' => '/',
                'title' => 'KhordQuiz – Chord Quiz & Online Ear Training',
                'description' => "Test your musical ear with interactive chord quizzes, intervals, scales, melodies and progressions. Start your {$trialDays}-day free trial.",
                'breadcrumb' => null,
                'schema' => 'WebPage',
                'sitemap' => true,
                'updated' => null,
            ],
            'about' => [
                'path' => '/about',
                'title' => 'About KhordQuiz – Ear Training for Every Musician',
                'description' => 'Learn what KhordQuiz is, who it is for, and how its audio quizzes help beginner to advanced musicians recognize notes, chords and melodies by ear.',
                'breadcrumb' => 'About KhordQuiz',
                'schema' => 'AboutPage',
                'sitemap' => true,
                'updated' => null,
            ],
            'contact' => [
                'path' => '/contact',
                'title' => 'Contact KhordQuiz – Help & Support',
                'description' => 'Get in touch with the KhordQuiz team about your account, billing, a quiz or a bug. Send a message with the contact form or email us.',
                'breadcrumb' => 'Contact KhordQuiz',
                'schema' => 'ContactPage',
                'sitemap' => true,
                'updated' => null,
            ],
            'privacy' => [
                'path' => '/privacy-policy',
                'title' => 'Privacy Policy – KhordQuiz',
                'description' => 'How KhordQuiz collects, uses, stores and protects your personal information, and the choices and rights you have over it.',
                'breadcrumb' => 'Privacy Policy',
                'schema' => 'WebPage',
                'sitemap' => true,
                'updated' => self::effectiveDate('privacyPolicy'),
            ],
            'terms' => [
                'path' => '/terms',
                'title' => 'Terms of Service – KhordQuiz',
                'description' => 'The terms that apply when you use KhordQuiz, including accounts, paid plans, free trials, cancellations and refunds.',
                'breadcrumb' => 'Terms of Service',
                'schema' => 'WebPage',
                'sitemap' => true,
                'updated' => self::effectiveDate('termsOfService'),
            ],
            'login' => [
                'path' => '/login',
                'title' => 'Sign In to KhordQuiz',
                'description' => 'Sign in to your KhordQuiz account to continue your ear-training quizzes and see your progress.',
                'breadcrumb' => null,
                'schema' => 'WebPage',
                'sitemap' => false,
                'updated' => null,
            ],
            'signup' => [
                'path' => '/signup',
                'title' => 'Create Your KhordQuiz Account',
                'description' => "Create a KhordQuiz account and choose a monthly, yearly or lifetime plan. Monthly and yearly plans start with a {$trialDays}-day free trial.",
                'breadcrumb' => null,
                'schema' => 'WebPage',
                'sitemap' => true,
                'updated' => null,
            ],
        ];
    }

    public static function url(string $path = '/'): string
    {
        return config('seo.url').($path === '/' ? '/' : '/'.ltrim($path, '/'));
    }

    /**
     * The title and head tags of a public page, or null when the route isn't one.
     * app.blade.php prints them for crawlers and Components/Site/Seo.jsx keeps them
     * current as visitors move between pages; `key` lets Inertia match the two up.
     *
     * @return array{title: string, tags: list<array{element: string, key: string, attributes: array<string, string>}>}|null
     */
    public static function metadata(?string $routeName): ?array
    {
        $page = self::find($routeName);

        if (! $page) {
            return null;
        }

        $url = self::url($page['path']);
        $image = config('seo.share_image');
        $named = [
            'description' => $page['description'],
            'robots' => 'index, follow, max-image-preview:large, max-snippet:-1',
            'twitter:card' => 'summary_large_image',
            'twitter:title' => $page['title'],
            'twitter:description' => $page['description'],
            'twitter:image' => self::url($image['path']),
            'twitter:image:alt' => $image['alt'],
        ];
        $openGraph = [
            'og:type' => 'website',
            'og:site_name' => config('seo.name'),
            'og:locale' => 'en_US',
            'og:url' => $url,
            'og:title' => $page['title'],
            'og:description' => $page['description'],
            'og:image' => self::url($image['path']),
            'og:image:width' => (string) $image['width'],
            'og:image:height' => (string) $image['height'],
            'og:image:alt' => $image['alt'],
        ];

        return [
            'title' => $page['title'],
            'tags' => [
                ['element' => 'link', 'key' => 'canonical', 'attributes' => ['rel' => 'canonical', 'href' => $url]],
                ...array_map(fn (string $name, string $content) => ['element' => 'meta', 'key' => $name, 'attributes' => ['name' => $name, 'content' => $content]], array_keys($named), $named),
                ...array_map(fn (string $property, string $content) => ['element' => 'meta', 'key' => $property, 'attributes' => ['property' => $property, 'content' => $content]], array_keys($openGraph), $openGraph),
            ],
        ];
    }

    private static function effectiveDate(string $document): string
    {
        return Carbon::parse(PublicContent::legal($document)['effectiveDate'])->toDateString();
    }
}
