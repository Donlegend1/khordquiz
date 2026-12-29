<?php

namespace App\Support\Seo;

/**
 * schema.org JSON-LD for the public pages. One @graph per page, whose nodes
 * refer to each other by @id. Every value is also visible on the website.
 */
class StructuredData
{
    /**
     * @return array<string, mixed>|null
     */
    public static function forPage(?string $routeName): ?array
    {
        $page = PublicPages::find($routeName);

        if (! $page) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => array_values(array_filter([
                self::organization(),
                self::website(),
                self::webPage($routeName, $page),
                self::breadcrumbs($page),
                $routeName === 'home' ? self::application() : null,
                $routeName === 'home' ? self::faqPage() : null,
            ])),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function organization(): array
    {
        $logo = config('seo.logo');

        return array_filter([
            '@type' => 'Organization',
            '@id' => self::id('organization'),
            'name' => config('seo.name'),
            'url' => PublicPages::url(),
            'description' => config('seo.description'),
            'email' => config('seo.email'),
            'logo' => [
                '@type' => 'ImageObject',
                'url' => PublicPages::url($logo['path']),
                'width' => $logo['width'],
                'height' => $logo['height'],
            ],
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'contactType' => 'customer support',
                'email' => config('seo.email'),
                'url' => PublicPages::url('/contact'),
            ],
            'sameAs' => config('seo.same_as'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => self::id('website'),
            'name' => config('seo.name'),
            'url' => PublicPages::url(),
            'inLanguage' => 'en',
            'publisher' => ['@id' => self::id('organization')],
        ];
    }

    /**
     * @param  array<string, mixed>  $page
     * @return array<string, mixed>
     */
    private static function webPage(string $routeName, array $page): array
    {
        $url = PublicPages::url($page['path']);

        return array_filter([
            '@type' => $page['schema'],
            '@id' => "{$url}#webpage",
            'url' => $url,
            'name' => $page['title'],
            'description' => $page['description'],
            'inLanguage' => 'en',
            'isPartOf' => ['@id' => self::id('website')],
            'dateModified' => $page['updated'],
            'breadcrumb' => $page['breadcrumb'] ? ['@id' => "{$url}#breadcrumb"] : null,
            'mainEntity' => match ($routeName) {
                'home' => ['@id' => self::id('app')],
                'about', 'contact' => ['@id' => self::id('organization')],
                default => null,
            },
        ]);
    }

    /**
     * @param  array<string, mixed>  $page
     * @return array<string, mixed>|null
     */
    private static function breadcrumbs(array $page): ?array
    {
        if (! $page['breadcrumb']) {
            return null;
        }

        $url = PublicPages::url($page['path']);

        return [
            '@type' => 'BreadcrumbList',
            '@id' => "{$url}#breadcrumb",
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => PublicPages::url()],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $page['breadcrumb'], 'item' => $url],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function application(): array
    {
        return [
            '@type' => 'WebApplication',
            '@id' => self::id('app'),
            'name' => config('seo.name'),
            'url' => PublicPages::url(),
            'description' => config('seo.description'),
            'applicationCategory' => 'EducationalApplication',
            'operatingSystem' => 'Any (web browser)',
            'browserRequirements' => 'Requires JavaScript',
            'featureList' => PublicContent::features(),
            'publisher' => ['@id' => self::id('organization')],
            'offers' => array_map(self::offer(...), PublicContent::plans()),
        ];
    }

    /**
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    private static function offer(array $plan): array
    {
        $billing = match ($plan['id']) {
            'monthly' => 'P1M',
            'yearly' => 'P1Y',
            default => null,
        };

        return array_filter([
            '@type' => 'Offer',
            'name' => "KhordQuiz {$plan['name']}",
            'description' => $plan['billing'].($plan['free_trial_days'] ? ", after a {$plan['free_trial_days']}-day free trial" : ''),
            'url' => PublicPages::url().'#pricing',
            'price' => $plan['amount'],
            'priceCurrency' => $plan['currency'],
            'priceSpecification' => $billing ? [
                '@type' => 'UnitPriceSpecification',
                'price' => $plan['amount'],
                'priceCurrency' => $plan['currency'],
                'billingDuration' => $billing,
            ] : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function faqPage(): array
    {
        return [
            '@type' => 'FAQPage',
            '@id' => self::id('faqs'),
            'url' => PublicPages::url().'#faqs',
            'isPartOf' => ['@id' => PublicPages::url().'#webpage'],
            'mainEntity' => collect(PublicContent::faqs())->flatMap(fn (array $group) => $group['items'])->map(fn (array $item) => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => implode("\n\n", $item['answer'])],
            ])->all(),
        ];
    }

    private static function id(string $fragment): string
    {
        return PublicPages::url()."#{$fragment}";
    }
}
