<?php

namespace App\Support\Seo;

use App\Models\Quiz;
use App\Models\Setting;
use App\Support\Plans;
use App\Support\QuizCatalog;
use Illuminate\Support\Str;

/**
 * What anyone can already read on the public website, for everything that isn't
 * the React page itself: structured data, llms.txt, Markdown versions of pages
 * and the read-only MCP tools. Copy comes from the same JSON files the page
 * components import. Never add member data, quiz questions or answers here.
 */
class PublicContent
{
    /**
     * @return array<mixed>
     */
    private static function data(string $file): array
    {
        static $loaded = [];

        return $loaded[$file] ??= json_decode((string) file_get_contents(resource_path("js/data/{$file}.json")), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @return array{title: string, effectiveDate: string, intro: list<array<string, mixed>>, sections: list<array<string, mixed>>}
     */
    public static function legal(string $document): array
    {
        return self::data("legal/{$document}");
    }

    /**
     * @return list<array{name: string, items: list<array{question: string, answer: list<string>}>}>
     */
    public static function faqs(): array
    {
        return array_map(fn (array $group) => [
            'name' => $group['name'],
            'items' => array_map(fn (array $item) => [
                'question' => $item['question'],
                'answer' => str_replace(':email', config('seo.email'), $item['answer']),
            ], $group['items']),
        ], self::data('site/faqs'));
    }

    /**
     * Published quizzes by learning path, in teaching order. Titles only.
     *
     * @return array{paths: list<array{level: string, categories: list<array{name: string, quizzes: list<string>}>}>, totals: array{categories: int, quizzes: int}}
     */
    public static function catalog(): array
    {
        $quizzes = Quiz::query()->where('is_published', true)->where('question_count', '>', 0)
            ->get(['title', 'category', 'difficulty'])
            ->sortBy(function (Quiz $quiz): array {
                $category = array_search($quiz->category, Quiz::CATEGORIES, true);
                $lesson = array_search($quiz->title, QuizCatalog::subcategories($quiz->category), true);

                return [$category === false ? PHP_INT_MAX : $category, $lesson === false ? PHP_INT_MAX : $lesson, $quiz->title];
            });

        return [
            'paths' => collect(Quiz::DIFFICULTIES)->map(fn (string $level) => [
                'level' => $level,
                'categories' => $quizzes->where('difficulty', $level)->groupBy('category')
                    ->map(fn ($lessons, string $category) => [
                        'name' => $category,
                        'quizzes' => $lessons->pluck('title')->values()->all(),
                    ])->values()->all(),
            ])->all(),
            'totals' => ['categories' => $quizzes->pluck('category')->unique()->count(), 'quizzes' => $quizzes->count()],
        ];
    }

    public static function pathIntro(string $level): string
    {
        return self::data('site/categories')['paths'][$level] ?? '';
    }

    public static function categoryDescription(string $category): string
    {
        return self::data('site/categories')['categories'][$category] ?? 'Develop your listening skills with these quizzes.';
    }

    /**
     * App\Support\Plans with the price split into an amount and currency.
     *
     * @return list<array{id: string, name: string, price: string, amount: string, currency: string, billing: string, free_trial_days: int}>
     */
    public static function plans(): array
    {
        return array_values(array_map(fn (array $plan) => [
            'id' => $plan['id'],
            'name' => $plan['label'],
            'price' => $plan['price'],
            'amount' => Str::match('/\d+(?:\.\d+)?/', $plan['price']),
            'currency' => 'USD',
            'billing' => $plan['subtitle'],
            'free_trial_days' => $plan['id'] === 'lifetime' ? 0 : Plans::TRIAL_DAYS,
        ], Plans::all()));
    }

    public static function appStatus(): string
    {
        return Setting::appsAvailable()
            ? 'The KhordQuiz apps are available on the App Store and Google Play.'
            : 'The KhordQuiz mobile apps are coming soon to the App Store and Google Play.';
    }

    /**
     * The Markdown version of a public page, or null when it has none.
     */
    public static function markdown(string $routeName): ?string
    {
        return match ($routeName) {
            'home' => self::homeMarkdown(),
            'about' => self::aboutMarkdown(),
            'contact' => self::contactMarkdown(),
            'privacy' => self::legalMarkdown('privacyPolicy'),
            'terms' => self::legalMarkdown('termsOfService'),
            default => null,
        };
    }

    public static function llmsTxt(): string
    {
        $pages = PublicPages::all();

        return self::lines([
            '# '.config('seo.name'),
            '',
            '> '.config('seo.description'),
            '',
            self::faqAnswer('Who is KhordQuiz for?').' '.self::faqAnswer('Is KhordQuiz suitable for beginners?'),
            '',
            self::faqAnswer('How does KhordQuiz work?'),
            '',
            'KhordQuiz runs in a web browser at '.PublicPages::url().'. '.self::appStatus(),
            '',
            'Quizzes, progress and account pages need a KhordQuiz account and are not public.',
            '',
            '## Key features',
            '',
            ...array_map(fn (string $feature) => "- {$feature}", self::features()),
            '',
            '## Learning paths and ear-training categories',
            '',
            ...self::catalogLines('###'),
            '## Subscription plans and free trial',
            '',
            ...self::planLines(),
            '',
            '## Public pages',
            '',
            '- ['.$pages['home']['title'].']('.PublicPages::url().'): '.$pages['home']['description'],
            '- [Pricing]('.PublicPages::url().'#pricing): Current plans and prices',
            '- [FAQs]('.PublicPages::url().'#faqs): Frequently asked questions',
            '- [About KhordQuiz]('.PublicPages::url('/about').'): '.$pages['about']['description'],
            '- [Contact KhordQuiz]('.PublicPages::url('/contact').'): '.$pages['contact']['description'],
            '',
            '## Contact',
            '',
            '- Email: '.config('seo.email'),
            '- Contact form: '.PublicPages::url('/contact'),
            '',
            '## Optional',
            '',
            '- [Privacy Policy]('.PublicPages::url('/privacy-policy').'): '.$pages['privacy']['description'],
            '- [Terms of Service]('.PublicPages::url('/terms').'): '.$pages['terms']['description'],
            '- [MCP server]('.PublicPages::url('/mcp').'): Read-only Model Context Protocol endpoint for the information on this page',
        ]);
    }

    /**
     * Features described on the public site (Pricing and Features sections).
     *
     * @return list<string>
     */
    public static function features(): array
    {
        return [
            'Audio quizzes with instant feedback after each answer',
            'Every quiz category and level, with unlimited practice and reviews',
            'A choice of instrument sounds',
            'A quick guide with an example for each quiz',
            'Progress tracking and daily goals',
            'Personal For You recommendations',
            'Quiz challenges between friends',
        ];
    }

    private static function homeMarkdown(): string
    {
        return self::lines([
            '# KhordQuiz – Train Your Ear Through Smart Quizzes',
            '',
            config('seo.description'),
            '',
            '## Features',
            '',
            ...array_map(fn (string $feature) => "- {$feature}", self::features()),
            '',
            '## Learning paths and categories',
            '',
            ...self::catalogLines('###'),
            '## Pricing',
            '',
            ...self::planLines(),
            '',
            self::appStatus(),
            '',
            '## Frequently asked questions',
            '',
            ...collect(self::faqs())->flatMap(fn (array $group) => [
                "### {$group['name']}",
                '',
                ...collect($group['items'])->flatMap(fn (array $item) => ["#### {$item['question']}", '', implode("\n\n", $item['answer']), ''])->all(),
            ])->all(),
            ...self::siteLinks(),
        ]);
    }

    private static function aboutMarkdown(): string
    {
        return self::lines([
            '# About KhordQuiz',
            '',
            self::faqAnswer('What is KhordQuiz?'),
            '',
            '## Who KhordQuiz is for',
            '',
            self::faqAnswer('Who is KhordQuiz for?'),
            '',
            '## What you can train',
            '',
            self::faqAnswer('What exactly can I train with KhordQuiz?'),
            '',
            '## How it works',
            '',
            self::faqAnswer('How does KhordQuiz work?'),
            '',
            '## Learning paths',
            '',
            ...array_map(fn (string $level) => "- **{$level}:** ".self::pathIntro($level), Quiz::DIFFICULTIES),
            '',
            '## Who runs KhordQuiz',
            '',
            'KhordQuiz is operated by '.config('seo.operator').'.',
            '',
            ...self::siteLinks(),
        ]);
    }

    private static function contactMarkdown(): string
    {
        return self::lines([
            '# Contact KhordQuiz',
            '',
            'Questions, feedback or a problem to report? Email us or use the contact form.',
            '',
            '- Email: ['.config('seo.email').'](mailto:'.config('seo.email').')',
            '- Contact form: '.PublicPages::url('/contact'),
            '',
            '## Reporting a bug',
            '',
            implode("\n\n", self::faq('What happens if I encounter a bug?')['answer']),
            '',
            ...self::siteLinks(),
        ]);
    }

    private static function legalMarkdown(string $document): string
    {
        $legal = self::legal($document);
        $block = fn (array $block): string => match ($block['type']) {
            'subheading' => "### {$block['text']}",
            'list' => implode("\n", array_map(fn (string $item) => "- {$item}", $block['items'])),
            default => $block['text'],
        };

        return self::lines([
            "# {$legal['title']}",
            '',
            "Effective {$legal['effectiveDate']}",
            '',
            ...collect($legal['intro'])->flatMap(fn (array $item) => [$block($item), ''])->all(),
            ...collect($legal['sections'])->flatMap(fn (array $section) => [
                '## '.self::escapeNumbering($section['title']),
                '',
                ...collect($section['blocks'])->flatMap(fn (array $item) => [$block($item), ''])->all(),
            ])->all(),
            ...self::siteLinks(),
        ]);
    }

    /**
     * Keeps "1. About" as heading text instead of a list marker inside the heading.
     */
    private static function escapeNumbering(string $title): string
    {
        return (string) preg_replace('/^(\d+)\./', '$1\\.', $title);
    }

    /**
     * @return list<string>
     */
    private static function catalogLines(string $heading): array
    {
        return collect(self::catalog()['paths'])->flatMap(fn (array $path) => [
            "{$heading} {$path['level']}",
            '',
            self::pathIntro($path['level']),
            '',
            ...array_map(fn (array $category) => "- **{$category['name']}:** ".self::categoryDescription($category['name']), $path['categories']),
            ...($path['categories'] ? [''] : []),
        ])->all();
    }

    /**
     * @return list<string>
     */
    private static function planLines(): array
    {
        return [
            ...array_map(fn (array $plan) => "- **{$plan['name']}:** {$plan['price']} {$plan['currency']}. {$plan['billing']}. ".($plan['free_trial_days'] ? "Includes a {$plan['free_trial_days']}-day free trial." : 'No free trial.'), self::plans()),
            '',
            self::faqAnswer('Is there a free trial?'),
        ];
    }

    /**
     * @return list<string>
     */
    private static function siteLinks(): array
    {
        return [
            '## More from KhordQuiz',
            '',
            '- [Home]('.PublicPages::url().')',
            '- [Pricing]('.PublicPages::url().'#pricing)',
            '- [FAQs]('.PublicPages::url().'#faqs)',
            '- [About KhordQuiz]('.PublicPages::url('/about').')',
            '- [Contact KhordQuiz]('.PublicPages::url('/contact').')',
            '- [Privacy Policy]('.PublicPages::url('/privacy-policy').')',
            '- [Terms of Service]('.PublicPages::url('/terms').')',
        ];
    }

    /**
     * @return array{question: string, answer: list<string>}
     */
    private static function faq(string $question): array
    {
        return collect(self::faqs())->flatMap(fn (array $group) => $group['items'])->firstOrFail('question', $question);
    }

    /**
     * The first paragraph of an answer, reading on its own without the question.
     */
    private static function faqAnswer(string $question): string
    {
        return (string) preg_replace('/^(Yes|No)\. /', '', self::faq($question)['answer'][0]);
    }

    /**
     * @param  list<string>  $lines
     */
    private static function lines(array $lines): string
    {
        return rtrim(implode("\n", $lines))."\n";
    }
}
