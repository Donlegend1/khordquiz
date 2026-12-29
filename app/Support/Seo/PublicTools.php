<?php

namespace App\Support\Seo;

use App\Models\Quiz;
use InvalidArgumentException;

/**
 * Read-only tools for AI agents, served by the MCP endpoint and, in browsers
 * that support WebMCP, registered from the same definitions by
 * resources/js/lib/webmcp.js. They only return what the public website shows:
 * no member data, quiz questions, answers or checkout actions.
 */
class PublicTools
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function definitions(): array
    {
        $level = ['type' => 'string', 'enum' => Quiz::DIFFICULTIES];
        $strings = ['type' => 'array', 'items' => ['type' => 'string']];

        return [
            self::tool(
                'get_platform_info',
                'About KhordQuiz',
                'Get public information about KhordQuiz: what it is, who it is for, its main features, app availability, website links and contact email.',
                [],
                [
                    'name' => ['type' => 'string'],
                    'description' => ['type' => 'string'],
                    'audience' => ['type' => 'string'],
                    'features' => $strings,
                    'apps' => ['type' => 'string'],
                    'links' => ['type' => 'object', 'additionalProperties' => ['type' => 'string']],
                    'email' => ['type' => 'string'],
                ],
            ),
            self::tool(
                'list_quiz_categories',
                'List quiz categories',
                'List the published ear-training quiz categories, grouped by learning path, with a short description and the number of quizzes in each. Does not return questions or answers.',
                ['level' => [...$level, 'description' => 'Only list categories in this learning path.']],
                [
                    'total_categories' => ['type' => 'integer'],
                    'total_quizzes' => ['type' => 'integer'],
                    'paths' => ['type' => 'array', 'items' => ['type' => 'object']],
                ],
            ),
            self::tool(
                'compare_subscription_plans',
                'Compare subscription plans',
                'Compare the KhordQuiz monthly, yearly and lifetime plans: price, billing and free trial. Cannot start a purchase or change a subscription.',
                [],
                [
                    'plans' => ['type' => 'array', 'items' => ['type' => 'object']],
                    'pricing_url' => ['type' => 'string'],
                ],
            ),
            self::tool(
                'recommend_learning_path',
                'Recommend a learning path',
                'Recommend where to start on KhordQuiz for a given ear-training level, with the categories to work through in order.',
                ['skill_level' => [...$level, 'description' => "The learner's current ear-training level."]],
                [
                    'level' => ['type' => 'string'],
                    'why' => ['type' => 'string'],
                    'start_with' => ['type' => ['string', 'null']],
                    'categories' => ['type' => 'array', 'items' => ['type' => 'object']],
                    'next_level' => ['type' => ['string', 'null']],
                ],
                ['skill_level'],
            ),
            self::tool(
                'get_faqs',
                'Get FAQs',
                'Get the public frequently asked questions and answers, optionally limited to one topic.',
                ['topic' => ['type' => 'string', 'enum' => array_column(PublicContent::faqs(), 'name'), 'description' => 'Only return questions about this topic.']],
                ['topics' => ['type' => 'array', 'items' => ['type' => 'object']]],
            ),
        ];
    }

    public static function exists(string $name): bool
    {
        return in_array($name, array_column(self::definitions(), 'name'), true);
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException when an argument isn't valid; the message is safe to show.
     */
    public static function call(string $name, array $arguments): array
    {
        self::validate($name, $arguments);

        return match ($name) {
            'get_platform_info' => self::platformInfo(),
            'list_quiz_categories' => self::categories($arguments['level'] ?? null),
            'compare_subscription_plans' => [
                'plans' => PublicContent::plans(),
                'pricing_url' => PublicPages::url().'#pricing',
            ],
            'recommend_learning_path' => self::learningPath($arguments['skill_level']),
            'get_faqs' => ['topics' => array_values(array_filter(
                PublicContent::faqs(),
                fn (array $group) => ! isset($arguments['topic']) || $group['name'] === $arguments['topic'],
            ))],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private static function platformInfo(): array
    {
        return [
            'name' => config('seo.name'),
            'description' => config('seo.description'),
            'audience' => 'Musicians and instrumentalists of different experience levels, including beginners.',
            'features' => PublicContent::features(),
            'apps' => PublicContent::appStatus(),
            'links' => [
                'website' => PublicPages::url(),
                'pricing' => PublicPages::url().'#pricing',
                'about' => PublicPages::url('/about'),
                'contact' => PublicPages::url('/contact'),
                'privacy_policy' => PublicPages::url('/privacy-policy'),
                'terms' => PublicPages::url('/terms'),
            ],
            'email' => config('seo.email'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function categories(?string $level): array
    {
        $catalog = PublicContent::catalog();

        return [
            'total_categories' => $catalog['totals']['categories'],
            'total_quizzes' => $catalog['totals']['quizzes'],
            'paths' => collect($catalog['paths'])
                ->filter(fn (array $path) => $level === null || $path['level'] === $level)
                ->map(fn (array $path) => ['level' => $path['level'], 'categories' => self::describe($path['categories'])])
                ->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function learningPath(string $level): array
    {
        $path = collect(PublicContent::catalog()['paths'])->firstWhere('level', $level);

        return [
            'level' => $level,
            'why' => PublicContent::pathIntro($level),
            'start_with' => $path['categories'][0]['name'] ?? null,
            'categories' => self::describe($path['categories']),
            'next_level' => Quiz::DIFFICULTIES[array_search($level, Quiz::DIFFICULTIES, true) + 1] ?? null,
        ];
    }

    /**
     * @param  list<array{name: string, quizzes: list<string>}>  $categories
     * @return list<array{name: string, description: string, quizzes: int}>
     */
    private static function describe(array $categories): array
    {
        return array_map(fn (array $category) => [
            'name' => $category['name'],
            'description' => PublicContent::categoryDescription($category['name']),
            'quizzes' => count($category['quizzes']),
        ], $categories);
    }

    /**
     * Checks arguments against the tool's own input schema (string enums only).
     *
     * @param  array<string, mixed>  $arguments
     */
    private static function validate(string $name, array $arguments): void
    {
        $schema = collect(self::definitions())->firstWhere('name', $name)['inputSchema'];
        $properties = (array) $schema['properties'];

        foreach ($schema['required'] ?? [] as $required) {
            if (! array_key_exists($required, $arguments)) {
                throw new InvalidArgumentException("Missing required argument: {$required}.");
            }
        }

        foreach ($arguments as $argument => $value) {
            if (! isset($properties[$argument])) {
                throw new InvalidArgumentException("Unknown argument: {$argument}.");
            }

            if (! in_array($value, $properties[$argument]['enum'], true)) {
                throw new InvalidArgumentException("{$argument} must be one of: ".implode(', ', $properties[$argument]['enum']).'.');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $output
     * @param  list<string>  $required
     * @return array<string, mixed>
     */
    private static function tool(string $name, string $title, string $description, array $input, array $output, array $required = []): array
    {
        return [
            'name' => $name,
            'title' => $title,
            'description' => $description,
            'inputSchema' => array_filter([
                'type' => 'object',
                'properties' => (object) $input,
                'required' => $required,
            ]) + ['additionalProperties' => false],
            'outputSchema' => [
                'type' => 'object',
                'properties' => $output,
                'required' => array_keys($output),
            ],
            'annotations' => [
                'readOnlyHint' => true,
                'destructiveHint' => false,
                'idempotentHint' => true,
                'openWorldHint' => false,
            ],
        ];
    }
}
