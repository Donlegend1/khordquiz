// WebMCP: lets an AI agent built into the visitor's browser use the site's read-only public
// tools (App\Support\Seo\PublicTools) through the same /mcp endpoint other agents use.
//
// The API is still a draft and has moved twice, so each version is detected:
//   window.toolManager       the draft since December 2026
//   document.modelContext    Chrome's origin trial
//   navigator.modelContext   earlier Chrome versions
// Browsers with none of them never load anything.

const PROTOCOL = '2025-11-25';

async function callServer(method, params, signal) {
    const response = await fetch('/mcp', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream', 'MCP-Protocol-Version': PROTOCOL },
        credentials: 'omit',
        body: JSON.stringify({ jsonrpc: '2.0', id: 1, method, params }),
        signal,
    });
    const { result, error } = await response.json();
    if (error) throw new Error(error.message);
    return result;
}

function describe({ name, title, description, inputSchema, outputSchema }, isToolManager) {
    const execute = async (input, options) => {
        const result = await callServer('tools/call', { name, arguments: input ?? {} }, options?.signal);
        if (result.isError) throw new Error(result.content[0].text);
        return result.structuredContent;
    };

    return isToolManager
        ? { name, execute, naturalLanguageProperties: { title, description, inputSchema, outputSchema, annotations: { effectHint: 'none', outputTrustHint: 'trusted', audienceHint: 'user' } } }
        : { name, title, description, inputSchema, outputSchema, annotations: { readOnlyHint: true }, execute };
}

// Registers the tools until `signal` aborts.
export function registerPublicTools(signal) {
    const toolManager = window.toolManager;
    const registry = toolManager ?? document.modelContext ?? navigator.modelContext;
    if (typeof registry?.registerTool !== 'function') return;

    const registered = callServer('tools/list', {}, signal)
        // Settled one by one: a tool the browser rejects shouldn't take the others with it.
        .then(({ tools }) => Promise.allSettled(tools.map(async (tool) => registry.registerTool(describe(tool, Boolean(toolManager)), { signal }))))
        .catch(() => {});

    registry.waitForToolsUntil?.(registered);
}
