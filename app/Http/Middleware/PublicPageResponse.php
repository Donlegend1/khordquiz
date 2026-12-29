<?php

namespace App\Http\Middleware;

use App\Support\Seo\PublicContent;
use App\Support\Seo\PublicPages;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\AcceptHeader;
use Symfony\Component\HttpFoundation\Response;

/**
 * What crawlers and AI agents need from the web routes: public pages answer on
 * one hostname and can be read as Markdown; every other page is kept out of
 * search results.
 */
class PublicPageResponse
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $routeName = $request->isMethodSafe() ? $request->route()?->getName() : null;
        $page = PublicPages::find($routeName);

        if (! $page) {
            $response = $next($request);
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

            return $response;
        }

        if ($request->getHost() === 'www.'.parse_url(config('seo.url'), PHP_URL_HOST)) {
            $query = $request->getQueryString();

            return redirect()->away(PublicPages::url($page['path']).($query ? "?{$query}" : ''), 301);
        }

        $markdown = $this->prefersMarkdown($request) ? PublicContent::markdown($routeName) : null;
        $response = $markdown === null
            ? $next($request)
            : response($markdown, 200, ['Content-Type' => 'text/markdown; charset=utf-8']);

        $response->setVary('Accept', false);

        if ($signal = config('seo.content_signal')) {
            $response->headers->set('Content-Signal', $signal);
        }

        return $response;
    }

    /**
     * Only when text/markdown is asked for by name, and not ranked below HTML.
     * Browsers and Inertia visits never ask for it.
     */
    private function prefersMarkdown(Request $request): bool
    {
        if ($request->header('X-Inertia')) {
            return false;
        }

        $accept = AcceptHeader::fromString($request->header('Accept'));

        if (! $accept->has('text/markdown')) {
            return false;
        }

        $quality = $accept->get('text/markdown')->getQuality();

        return $quality > 0 && $quality >= ($accept->has('text/html') ? $accept->get('text/html')->getQuality() : 0);
    }
}
