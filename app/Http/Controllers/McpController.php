<?php

namespace App\Http\Controllers;

use App\Support\Seo\PublicPages;
use App\Support\Seo\PublicTools;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;

/**
 * A public, read-only Model Context Protocol server (Streamable HTTP) with no
 * sessions, so it needs nothing beyond normal PHP requests. It speaks the
 * current stateless protocol, and the older "initialize" handshake that many
 * clients still use.
 *
 * @see https://modelcontextprotocol.io/specification/2026-07-28/basic/transports/streamable-http
 * @see https://github.com/modelcontextprotocol/experimental-ext-server-card/blob/main/docs/discovery.md
 */
class McpController extends Controller
{
    private const VERSION = '1.0.0';

    private const CURRENT_PROTOCOLS = ['2026-07-28'];

    private const HANDSHAKE_PROTOCOLS = ['2025-11-25', '2025-06-18', '2025-03-26'];

    private const META = 'io.modelcontextprotocol/';

    private const HEADER_MISMATCH = -32020;

    private const UNSUPPORTED_VERSION = -32022;

    private const INVALID_REQUEST = -32600;

    private const METHOD_NOT_FOUND = -32601;

    private const INVALID_PARAMS = -32602;

    public function handle(Request $request): JsonResponse|Response
    {
        if (! $this->originIsAllowed($request)) {
            return $this->error(null, self::INVALID_REQUEST, 'Origin not allowed.', 403);
        }

        $message = json_decode($request->getContent(), true);

        if (! is_array($message) || ($message['jsonrpc'] ?? null) !== '2.0' || ! is_string($message['method'] ?? null)) {
            return $this->error(null, self::INVALID_REQUEST, 'Expected a single JSON-RPC 2.0 request.', 400);
        }

        if (! array_key_exists('id', $message)) {
            return response()->noContent(202);
        }

        $id = $message['id'];
        $params = $message['params'] ?? [];

        if (! is_string($id) && ! is_int($id)) {
            return $this->error(null, self::INVALID_REQUEST, 'The request id must be a string or an integer.', 400);
        }

        if (! is_array($params)) {
            return $this->error($id, self::INVALID_PARAMS, 'params must be an object.', 400);
        }

        $usesHandshake = $this->usesHandshakeProtocol($request, $message['method'], $params);

        if (! $usesHandshake && $rejection = $this->rejectInvalidMetadata($request, $id, $message['method'], $params)) {
            return $rejection;
        }

        return match ($message['method']) {
            'server/discover' => $this->result($id, $this->discovery(), $usesHandshake, cacheable: true),
            'initialize' => $this->result($id, $this->handshake($params), $usesHandshake),
            'ping' => $this->result($id, [], $usesHandshake),
            'tools/list' => $this->result($id, ['tools' => PublicTools::definitions()], $usesHandshake, cacheable: true),
            'tools/call' => $this->callTool($id, $params, $usesHandshake),
            default => $this->error($id, self::METHOD_NOT_FOUND, 'Method not found.', $usesHandshake ? 200 : 404),
        };
    }

    /**
     * The Server Card describing this server, for clients that discover it.
     */
    public function serverCard(Request $request): Response
    {
        return $this->document($request, [
            '$schema' => 'https://static.modelcontextprotocol.io/schemas/v1/server-card.schema.json',
            'name' => $this->serverName(),
            'title' => config('seo.name'),
            'version' => self::VERSION,
            'description' => 'Read-only public info: ear-training categories, learning paths, plans and FAQs.',
            'websiteUrl' => PublicPages::url(),
            'icons' => [['src' => PublicPages::url('/apple-touch-icon.png'), 'mimeType' => 'image/png', 'sizes' => ['180x180']]],
            'remotes' => [[
                'type' => 'streamable-http',
                'url' => PublicPages::url('/mcp'),
                'supportedProtocolVersions' => $this->protocols(),
            ]],
        ], 'application/mcp-server-card+json');
    }

    /**
     * The domain-level catalog that points to the Server Card.
     */
    public function catalog(Request $request): Response
    {
        return $this->document($request, [
            'specVersion' => '1.0',
            'entries' => [[
                'identifier' => 'urn:air:'.parse_url(config('seo.url'), PHP_URL_HOST).':mcp:public-info',
                'type' => 'application/mcp-server-card+json',
                'url' => PublicPages::url('/mcp/server-card'),
            ]],
        ], 'application/ai-catalog+json');
    }

    /**
     * Browsers send an Origin; only this site's own pages may call the endpoint
     * from one. MCP clients that aren't browsers don't send it.
     */
    private function originIsAllowed(Request $request): bool
    {
        $origin = $request->headers->get('Origin');

        return $origin === null || in_array($origin, [config('seo.url'), $request->getSchemeAndHttpHost()], true);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function usesHandshakeProtocol(Request $request, string $method, array $params): bool
    {
        if (isset($params['_meta'][self::META.'protocolVersion'])) {
            return false;
        }

        $version = $request->headers->get('MCP-Protocol-Version');

        return $method === 'initialize' || $version === null || in_array($version, self::HANDSHAKE_PROTOCOLS, true);
    }

    /**
     * Current-protocol requests repeat parts of the body in headers, and the two must match.
     *
     * @param  array<string, mixed>  $params
     */
    private function rejectInvalidMetadata(Request $request, string|int $id, string $method, array $params): ?JsonResponse
    {
        $version = $params['_meta'][self::META.'protocolVersion'] ?? null;

        if (! is_string($version) || ! is_array($params['_meta'][self::META.'clientCapabilities'] ?? null)) {
            return $this->error($id, self::INVALID_PARAMS, 'params._meta must include the protocol version and client capabilities.', 400);
        }

        $expected = ['MCP-Protocol-Version' => $version, 'Mcp-Method' => $method];

        if ($method === 'tools/call') {
            $expected['Mcp-Name'] = $params['name'] ?? null;
        }

        foreach ($expected as $header => $value) {
            if ($this->headerValue($request, $header) !== $value) {
                return $this->error($id, self::HEADER_MISMATCH, "Header mismatch: {$header} is missing or does not match the request body.", 400);
            }
        }

        if (! in_array($version, self::CURRENT_PROTOCOLS, true)) {
            return $this->error($id, self::UNSUPPORTED_VERSION, 'Unsupported protocol version', 400, [
                'supported' => $this->protocols(),
                'requested' => $version,
            ]);
        }

        return null;
    }

    private function headerValue(Request $request, string $header): ?string
    {
        $value = $request->headers->get($header);

        if ($value !== null && preg_match('/^=\?base64\?(.*)\?=$/', $value, $matches)) {
            return base64_decode($matches[1], true) ?: null;
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function discovery(): array
    {
        return [
            'supportedVersions' => $this->protocols(),
            'capabilities' => ['tools' => (object) []],
            'instructions' => $this->instructions(),
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function handshake(array $params): array
    {
        $requested = $params['protocolVersion'] ?? null;

        return [
            'protocolVersion' => in_array($requested, self::HANDSHAKE_PROTOCOLS, true) ? $requested : self::HANDSHAKE_PROTOCOLS[0],
            'capabilities' => ['tools' => (object) []],
            'serverInfo' => $this->serverInfo(),
            'instructions' => $this->instructions(),
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function callTool(string|int $id, array $params, bool $usesHandshake): JsonResponse
    {
        $name = $params['name'] ?? null;
        $arguments = $params['arguments'] ?? [];

        if (! is_string($name) || ! PublicTools::exists($name) || ! is_array($arguments)) {
            return $this->error($id, self::INVALID_PARAMS, 'Unknown tool or invalid arguments.', 200);
        }

        try {
            $output = PublicTools::call($name, $arguments);
        } catch (InvalidArgumentException $exception) {
            return $this->result($id, [
                'content' => [['type' => 'text', 'text' => $exception->getMessage()]],
                'isError' => true,
            ], $usesHandshake);
        }

        return $this->result($id, [
            'content' => [['type' => 'text', 'text' => json_encode($output, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]],
            'structuredContent' => $output,
            'isError' => false,
        ], $usesHandshake);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function result(string|int $id, array $result, bool $usesHandshake, bool $cacheable = false): JsonResponse
    {
        if (! $usesHandshake) {
            $result = [
                'resultType' => 'complete',
                ...$result,
                ...($cacheable ? ['ttlMs' => 3600000, 'cacheScope' => 'public'] : []),
                '_meta' => [self::META.'serverInfo' => $this->serverInfo()],
            ];
        }

        return $this->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => (object) $result]);
    }

    /**
     * @param  array<string, mixed>|null  $data
     */
    private function error(string|int|null $id, int $code, string $message, int $status, ?array $data = null): JsonResponse
    {
        return $this->json([
            'jsonrpc' => '2.0',
            ...($id !== null ? ['id' => $id] : []),
            'error' => ['code' => $code, 'message' => $message, ...($data ? ['data' => $data] : [])],
        ], $status);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function json(array $body, int $status = 200): JsonResponse
    {
        return response()->json($body, $status, options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function document(Request $request, array $document, string $type): Response
    {
        $response = response(json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 200, [
            'Content-Type' => $type,
            'Cache-Control' => 'public, max-age=3600',
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET',
            'Access-Control-Allow-Headers' => 'Content-Type, If-None-Match',
            'Access-Control-Expose-Headers' => 'ETag',
        ]);
        $response->setEtag(md5((string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }

    /**
     * @return list<string>
     */
    private function protocols(): array
    {
        return [...self::CURRENT_PROTOCOLS, ...self::HANDSHAKE_PROTOCOLS];
    }

    /**
     * @return array<string, string>
     */
    private function serverInfo(): array
    {
        return ['name' => $this->serverName(), 'title' => config('seo.name'), 'version' => self::VERSION];
    }

    /**
     * The domain in reverse, as Server Cards require: com.khordquiz/public-info.
     */
    private function serverName(): string
    {
        return implode('.', array_reverse(explode('.', (string) parse_url(config('seo.url'), PHP_URL_HOST)))).'/public-info';
    }

    private function instructions(): string
    {
        return 'Public, read-only information about KhordQuiz. It cannot sign in, play quizzes, show quiz questions or answers, or change a subscription.';
    }
}
