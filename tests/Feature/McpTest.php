<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Support\Plans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class McpTest extends TestCase
{
    use RefreshDatabase;

    private const PROTOCOL = '2026-07-28';

    public function test_discovery_leads_to_an_endpoint_that_answers_as_described(): void
    {
        $catalog = $this->get('/.well-known/ai-catalog.json')->assertOk()->assertHeader('Content-Type', 'application/ai-catalog+json')->json();
        $card = $this->get(parse_url($catalog['entries'][0]['url'], PHP_URL_PATH))->assertOk()
            ->assertHeader('Content-Type', 'application/mcp-server-card+json')
            ->assertHeader('Access-Control-Allow-Origin', '*');

        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9.-]+\/[a-zA-Z0-9._-]+$/', $card->json('name'));
        $this->assertLessThanOrEqual(100, strlen($card->json('description')));
        $this->assertSame('/mcp', parse_url($card->json('remotes.0.url'), PHP_URL_PATH));

        $discovery = $this->rpc('server/discover')->assertOk()->json('result');
        $this->assertSame($card->json('remotes.0.supportedProtocolVersions'), $discovery['supportedVersions']);
        $this->assertSame($card->json('name'), $discovery['_meta']['io.modelcontextprotocol/serverInfo']['name']);
        $this->assertSame($card->json('version'), $discovery['_meta']['io.modelcontextprotocol/serverInfo']['version']);

        $this->get('/mcp/server-card', ['If-None-Match' => $card->headers->get('ETag')])->assertStatus(304);
    }

    public function test_every_tool_is_read_only_and_returns_its_declared_fields(): void
    {
        Quiz::factory()->create(['title' => 'Find the Note', 'category' => 'Relative Pitch']);
        $tools = $this->rpc('tools/list')->assertOk()->assertJsonPath('result.resultType', 'complete')->json('result.tools');
        $this->assertCount(5, $tools);

        foreach ($tools as $tool) {
            $this->assertTrue($tool['annotations']['readOnlyHint']);
            $arguments = $tool['name'] === 'recommend_learning_path' ? ['skill_level' => 'Beginner'] : [];
            $result = $this->tool($tool['name'], $arguments)->assertOk()->assertJsonPath('result.isError', false)->json('result');
            $this->assertSame($tool['outputSchema']['required'], array_keys($result['structuredContent']));
            $this->assertSame($result['structuredContent'], json_decode($result['content'][0]['text'], true));
        }
    }

    public function test_tools_return_published_catalog_and_current_plans(): void
    {
        Quiz::factory()->create(['title' => 'Find the Note', 'category' => 'Relative Pitch', 'difficulty' => 'Beginner']);
        Quiz::factory()->create(['title' => 'Draft', 'category' => 'Scales', 'difficulty' => 'Beginner', 'is_published' => false]);

        $this->tool('list_quiz_categories', ['level' => 'Beginner'])
            ->assertJsonPath('result.structuredContent.total_quizzes', 1)
            ->assertJsonCount(1, 'result.structuredContent.paths')
            ->assertJsonPath('result.structuredContent.paths.0.categories.0.name', 'Relative Pitch');
        $this->tool('recommend_learning_path', ['skill_level' => 'Beginner'])
            ->assertJsonPath('result.structuredContent.start_with', 'Relative Pitch')
            ->assertJsonPath('result.structuredContent.next_level', 'Intermediate');
        $this->tool('recommend_learning_path', ['skill_level' => 'Advanced'])
            ->assertJsonPath('result.structuredContent.next_level', null)
            ->assertJsonPath('result.structuredContent.start_with', null);
        $this->assertSame(array_column(Plans::all(), 'price'), array_column($this->tool('compare_subscription_plans')->json('result.structuredContent.plans'), 'price'));
        $this->tool('get_faqs', ['topic' => 'Support'])->assertJsonCount(1, 'result.structuredContent.topics');
    }

    public function test_invalid_tool_calls_explain_what_is_wrong(): void
    {
        $this->tool('recommend_learning_path')->assertOk()->assertJsonPath('result.isError', true)->assertSee('skill_level');
        $this->tool('recommend_learning_path', ['skill_level' => ['Beginner']])->assertJsonPath('result.isError', true);
        $this->tool('get_faqs', ['nope' => 1])->assertJsonPath('result.isError', true);
        $this->tool('delete_account')->assertJsonPath('error.code', -32602);
    }

    public function test_current_protocol_requests_are_validated(): void
    {
        $this->rpc('tools/list', headers: ['Mcp-Method' => 'tools/call'])->assertStatus(400)->assertJsonPath('error.code', -32020);
        $this->rpc('tools/list', version: '1900-01-01')->assertStatus(400)->assertJsonPath('error.code', -32022)->assertJsonPath('error.data.requested', '1900-01-01');
        $this->rpc('nope/nope')->assertNotFound()->assertJsonPath('error.code', -32601);
        $this->rpc('tools/call', ['name' => 'get_faqs'], ['Mcp-Name' => '=?base64?'.base64_encode('get_faqs').'?='])->assertOk()->assertJsonPath('result.isError', false);
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], ['MCP-Protocol-Version' => self::PROTOCOL])->assertStatus(400)->assertJsonPath('error.code', -32602);
    }

    public function test_clients_using_the_older_handshake_are_supported(): void
    {
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => '2025-06-18', 'capabilities' => [], 'clientInfo' => ['name' => 'test', 'version' => '1']]])
            ->assertOk()->assertJsonPath('result.protocolVersion', '2025-06-18')->assertHeaderMissing('Mcp-Session-Id');
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'], ['MCP-Protocol-Version' => '2025-06-18'])->assertStatus(202)->assertNoContent(202);
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'], ['MCP-Protocol-Version' => '2025-06-18'])->assertOk()->assertJsonCount(5, 'result.tools')->assertJsonMissingPath('result.resultType');
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 3, 'method' => 'ping'])->assertOk()->assertContent('{"jsonrpc":"2.0","id":3,"result":{}}');
    }

    public function test_malformed_and_cross_site_requests_are_refused(): void
    {
        $this->rpc('tools/list', headers: ['Origin' => 'https://evil.example'])->assertForbidden();
        $this->rpc('tools/list', headers: ['Origin' => 'https://khordquiz.com'])->assertOk();
        $this->call('POST', '/mcp', content: 'not json')->assertStatus(400)->assertJsonPath('error.code', -32600);
        $this->postJson('/mcp', [['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping']])->assertStatus(400);
        $this->get('/mcp')->assertStatus(405);
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function tool(string $name, array $arguments = []): TestResponse
    {
        return $this->rpc('tools/call', ['name' => $name, 'arguments' => $arguments], ['Mcp-Name' => $name]);
    }

    /**
     * @param  array<string, mixed>  $params
     * @param  array<string, string>  $headers
     */
    private function rpc(string $method, array $params = [], array $headers = [], string $version = self::PROTOCOL): TestResponse
    {
        return $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => $method,
            'params' => [...$params, '_meta' => [
                'io.modelcontextprotocol/protocolVersion' => $version,
                'io.modelcontextprotocol/clientInfo' => ['name' => 'test', 'version' => '1.0.0'],
                'io.modelcontextprotocol/clientCapabilities' => (object) [],
            ]],
        ], ['MCP-Protocol-Version' => $version, 'Mcp-Method' => $method, ...$headers]);
    }
}
