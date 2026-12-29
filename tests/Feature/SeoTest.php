<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\Setting;
use App\Models\User;
use App\Support\Plans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function publicPages(): array
    {
        return [
            'home' => ['/', 'WebPage'],
            'about' => ['/about', 'AboutPage'],
            'contact' => ['/contact', 'ContactPage'],
            'privacy' => ['/privacy-policy', 'WebPage'],
            'terms' => ['/terms', 'WebPage'],
            'login' => ['/login', 'WebPage'],
            'signup' => ['/signup', 'WebPage'],
        ];
    }

    #[DataProvider('publicPages')]
    public function test_public_pages_send_their_metadata_in_the_first_response(string $path, string $schemaType): void
    {
        $response = $this->get($path)->assertOk()->assertHeaderMissing('X-Robots-Tag');
        $url = "https://khordquiz.com{$path}";

        $response->assertSee('<link rel="canonical" href="'.$url.'" inertia="canonical">', false);
        $response->assertSee('<meta property="og:url" content="'.$url.'"', false);
        $response->assertDontSee('noindex');
        $this->assertSame(1, substr_count($response->getContent(), '<title'));
        $this->assertSame(1, substr_count($response->getContent(), '<meta name="description"'));
        $this->assertContains($schemaType, array_column($this->graph($response), '@type'));
        $this->assertContains('Organization', array_column($this->graph($response), '@type'));
    }

    public function test_titles_and_descriptions_are_unique(): void
    {
        $titles = $descriptions = [];

        foreach (self::publicPages() as [$path]) {
            $html = $this->get($path)->getContent();
            preg_match('/<title inertia>(.*?)<\/title>/', $html, $title);
            preg_match('/<meta name="description" content="(.*?)"/', $html, $description);
            $titles[] = $title[1];
            $descriptions[] = $description[1];
            $this->assertLessThanOrEqual(160, mb_strlen(html_entity_decode($description[1])), $path);
        }

        $this->assertSame($titles, array_unique($titles));
        $this->assertSame($descriptions, array_unique($descriptions));
        $this->assertSame('KhordQuiz – Chord Quiz &amp; Online Ear Training', $titles[0]);
    }

    public function test_the_signup_canonical_ignores_the_chosen_plan(): void
    {
        $this->get('/signup?plan=monthly')->assertSee('<link rel="canonical" href="https://khordquiz.com/signup"', false);
    }

    public function test_private_and_account_recovery_pages_are_not_indexed(): void
    {
        $this->get('/forgot-password')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $this->actingAs(User::factory()->subscribed()->create())->get('/dashboard')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_home_page_offers_match_the_plans_customers_are_charged(): void
    {
        $application = collect($this->graph($this->get('/')))->firstWhere('@type', 'WebApplication');

        $this->assertSame(
            array_column(Plans::all(), 'price'),
            array_map(fn (array $offer) => '$'.$offer['price'].match ($offer['priceSpecification']['billingDuration'] ?? null) {
                'P1M' => '/month', 'P1Y' => '/year', default => ''
            }, $application['offers']),
        );
        $this->get('/')->assertInertia(fn ($page) => $page->where('plans', Plans::all()));
    }

    public function test_home_page_faq_schema_matches_the_faq_copy(): void
    {
        $faq = collect($this->graph($this->get('/')))->firstWhere('@type', 'FAQPage');
        $copy = json_decode(file_get_contents(resource_path('js/data/site/faqs.json')), true);

        $this->assertSame(collect($copy)->flatMap(fn ($group) => array_column($group['items'], 'question'))->all(), array_column($faq['mainEntity'], 'name'));
        $this->assertStringNotContainsString(':email', json_encode($faq));
    }

    public function test_official_profiles_are_only_published_once_configured(): void
    {
        $this->assertArrayNotHasKey('sameAs', collect($this->graph($this->get('/')))->firstWhere('@type', 'Organization'));

        config(['seo.same_as' => ['https://example.com/khordquiz']]);
        $this->assertSame(['https://example.com/khordquiz'], collect($this->graph($this->get('/')))->firstWhere('@type', 'Organization')['sameAs']);
    }

    public function test_sitemap_lists_only_working_indexable_pages(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        preg_match_all('/<loc>(.*?)<\/loc>/', $response->getContent(), $locations);
        $urls = $locations[1];
        $this->assertCount(count($urls), simplexml_load_string($response->getContent())->url);

        $this->assertSame(array_map(fn ($path) => "https://khordquiz.com{$path}", ['/', '/about', '/contact', '/privacy-policy', '/terms', '/signup']), $urls);

        foreach ($urls as $url) {
            $this->get(parse_url($url, PHP_URL_PATH))->assertOk()->assertSee('<link rel="canonical" href="'.$url.'"', false);
        }

        Setting::put(Setting::SIGNUPS_OPEN, false);
        $this->get('/sitemap.xml')->assertDontSee('/signup');
        $this->get('/signup')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_robots_file_names_the_sitemap_and_does_not_block_public_pages(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));

        $this->assertStringContainsString('Sitemap: https://khordquiz.com/sitemap.xml', $robots);
        preg_match_all('/^Disallow: *(\S*)$/m', $robots, $rules);

        foreach ([...array_column(self::publicPages(), 0), '/llms.txt', '/mcp', '/build/', '/images/'] as $path) {
            foreach ($rules[1] as $rule) {
                $this->assertStringStartsNotWith($rule, $path);
            }
        }
    }

    public function test_content_signals_agree_between_robots_file_and_header(): void
    {
        preg_match('/^Content-Signal: (.+)$/mi', file_get_contents(public_path('robots.txt')), $published);
        $this->assertSame(config('seo.content_signal'), isset($published[1]) ? trim($published[1]) : null);

        $this->get('/')->assertHeaderMissing('Content-Signal');
        config(['seo.content_signal' => 'search=yes']);
        $this->get('/')->assertHeader('Content-Signal', 'search=yes');
        $this->get('/login')->assertHeader('Content-Signal', 'search=yes');
        $this->get('/forgot-password')->assertHeaderMissing('Content-Signal');
    }

    public function test_llms_txt_uses_current_plans_and_published_categories(): void
    {
        Quiz::factory()->create(['title' => 'Find the Note', 'category' => 'Relative Pitch']);
        Quiz::factory()->create(['title' => 'Hidden', 'category' => 'Scales', 'is_published' => false]);

        $response = $this->get('/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=utf-8');

        $this->assertStringStartsWith("# KhordQuiz\n\n> ", $response->getContent());
        $response->assertSee('Relative Pitch')->assertDontSee('**Scales')->assertSee('admin@khordquiz.com');
        foreach (Plans::all() as $plan) {
            $response->assertSee($plan['price']);
        }
        $response->assertSee(Plans::TRIAL_DAYS.'-day free trial');
    }

    public function test_public_pages_are_served_as_markdown_only_when_asked_for(): void
    {
        foreach (['/', '/about', '/contact', '/privacy-policy', '/terms'] as $path) {
            $markdown = $this->get($path, ['Accept' => 'text/markdown'])->assertOk()->assertHeader('Content-Type', 'text/markdown; charset=utf-8');
            $this->assertStringStartsWith('# ', $markdown->getContent());
            $this->assertContains('Accept', $markdown->baseResponse->getVary());
        }

        foreach (['text/html,application/xhtml+xml,*/*;q=0.8', '*/*', 'text/html, text/markdown;q=0.5', 'text/markdown;q=0'] as $accept) {
            $html = $this->get('/', ['Accept' => $accept])->assertOk();
            $this->assertStringStartsWith('text/html', $html->headers->get('Content-Type'));
            $this->assertContains('Accept', $html->baseResponse->getVary());
            $this->assertContains('X-Inertia', $html->baseResponse->getVary());
        }
    }

    public function test_member_pages_never_answer_in_markdown(): void
    {
        $this->get('/quiz', ['Accept' => 'text/markdown'])->assertRedirect(route('login'));
        $response = $this->actingAs(User::factory()->subscribed()->create())->get('/quiz', ['Accept' => 'text/markdown']);
        $this->assertStringStartsWith('text/html', $response->headers->get('Content-Type'));
    }

    public function test_www_redirects_to_the_canonical_host(): void
    {
        $this->get('https://www.khordquiz.com/about?ref=a')->assertStatus(301)->assertRedirect('https://khordquiz.com/about?ref=a');
        $this->get('https://khordquiz.com/about')->assertOk();
    }

    public function test_members_without_a_plan_can_open_the_public_pages(): void
    {
        $member = User::factory()->create();

        foreach (['home', 'about', 'contact', 'privacy', 'terms'] as $name) {
            $this->assertTrue(Route::has($name));
            $this->actingAs($member)->get(route($name))->assertOk();
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function graph(TestResponse $response): array
    {
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $matches);

        return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR)['@graph'];
    }
}
