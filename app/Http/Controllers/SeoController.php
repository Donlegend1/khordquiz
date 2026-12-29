<?php

namespace App\Http\Controllers;

use App\Support\Seo\PublicContent;
use App\Support\Seo\PublicPages;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $entries = collect(PublicPages::all())->where('sitemap', true)->map(function (array $page): string {
            $updated = $page['updated'] ? "<lastmod>{$page['updated']}</lastmod>" : '';

            return '    <url><loc>'.e(PublicPages::url($page['path']))."</loc>{$updated}</url>";
        })->implode("\n");

        return $this->publicFile(
            "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n{$entries}\n</urlset>\n",
            'application/xml; charset=utf-8',
        );
    }

    public function llms(): Response
    {
        return $this->publicFile(PublicContent::llmsTxt(), 'text/plain; charset=utf-8');
    }

    private function publicFile(string $body, string $type): Response
    {
        return response($body, 200, ['Content-Type' => $type, 'Cache-Control' => 'public, max-age=3600']);
    }
}
