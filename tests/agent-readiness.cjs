const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const root = path.resolve(__dirname, '..');
const script = fs.readFileSync(path.join(root, 'js/webmcp-public.js'), 'utf8');
assert.equal(script, fs.readFileSync(path.join(root, 'laravel/public/js/webmcp-public.js'), 'utf8'));
assert.equal(fs.readFileSync(path.join(root, 'includes/agent-readiness.php'), 'utf8'), fs.readFileSync(path.join(root, 'laravel/app/Support/AgentReadiness.php'), 'utf8'));
const noOutput = vm.runInNewContext(script, { document: {}, navigator: {} });
assert.equal(noOutput, undefined);
for (const modern of [true, false]) {
    const tools = [];
    const modelContext = { registerTool: tool => tools.push(tool) };
    vm.runInNewContext(script, {
        document: modern ? { modelContext } : {},
        navigator: modern ? { modelContext: { registerTool: () => assert.fail('registered twice') } } : { modelContext },
        fetch: async (url, options) => {
            assert.equal(url, '/llms.txt');
            assert.equal(options.credentials, 'omit');
            return new Response('# E-Digit Shop', { headers: { 'Content-Type': 'text/plain' } });
        },
    });
    assert.equal(tools.length, 1);
    assert.equal(tools[0].name, 'get_public_pages');
    assert.equal(tools[0].annotations.readOnlyHint, true);
    assert.equal(tools[0].inputSchema.additionalProperties, false);
    tools[0].execute({}).then(result => assert.equal(result.content[0].text, '# E-Digit Shop'));
}

async function smoke(base) {
    assert.ok(['127.0.0.1', 'localhost'].includes(new URL(base).hostname), 'Use an isolated local test server');
    const request = (p, init) => fetch(new URL(p, base), init);
    const rpc = (method, params, headers = {}) => request('/mcp', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream', ...headers },
        body: JSON.stringify({ jsonrpc: '2.0', id: 1, method, params }),
    });
    for (const [accept, type] of [['text/html', 'html'], ['text/markdown', 'markdown'], ['text/markdown;q=0, text/html', 'html'], ['text/markdown;q=0.1, text/html;q=0.9', 'html'], ['text/html', 'html']]) {
        const home = await request('/', { headers: { Accept: accept } });
        assert.equal(home.status, 200);
        assert.match(home.headers.get('Content-Type'), new RegExp('text/' + type));
        assert.match(home.headers.get('Vary'), /\bAccept\b/i);
        assert.match(home.headers.get('Link'), /\/llms\.txt/);
        assert.match(await home.text(), type === 'html' ? /webmcp-public\.js/ : /# E-Digit Shop/);
    }
    const llms = await request('/llms.txt');
    assert.equal(llms.status, 200);
    assert.match(llms.headers.get('Content-Type'), /text\/plain/);
    assert.match(await llms.text(), /\/a-propos/);
    const primary = await request('/mcp/server-card');
    const alias = await request('/.well-known/mcp/server-card.json');
    assert.equal(primary.status, 200);
    assert.equal(alias.status, 200);
    const card = await primary.json();
    assert.deepEqual(card, await alias.json());
    assert.ok(card.$schema);
    assert.match(card.remotes[0].url, /\/mcp$/);
    const init = await rpc('initialize', { protocolVersion: '2025-11-25', capabilities: {}, clientInfo: { name: 'local-test', version: '1' } });
    assert.equal((await init.json()).result.protocolVersion, '2025-11-25');
    assert.equal((await (await rpc('tools/list')).json()).result.tools[0].name, 'get_public_pages');
    const call = await rpc('tools/call', { name: 'get_public_pages', arguments: {} });
    assert.match((await call.json()).result.content[0].text, /\/boutique/);
    assert.equal((await rpc('tools/list', {}, { Origin: 'https://example.net' })).status, 403);
    assert.equal((await rpc('tools/list', {}, { 'MCP-Protocol-Version': '1999-01-01' })).status, 400);
    const oversize = await request('/mcp', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: 'a'.repeat(16385) });
    assert.equal(oversize.status, 413);
    assert.equal((await request('/mcp')).status, 405);
    const siteRobots = await request('/robots.txt');
    assert.equal(siteRobots.status, 200);
    assert.match(await siteRobots.text(), /Disallow: \/\n/);
    console.log('HTTP agent-readiness and staging robots smoke verified.');
}

if (process.env.AGENT_LOCAL_URL) smoke(process.env.AGENT_LOCAL_URL).catch(e => { console.error(e); process.exitCode = 1; });
else console.log('WebMCP modern/legacy API simulations and shared-file parity verified.');
