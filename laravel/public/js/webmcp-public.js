(() => {
    const context = [document.modelContext, navigator.modelContext]
        .find(candidate => typeof candidate?.registerTool === 'function');
    if (!context) return;

    try {
        Promise.resolve(context.registerTool({
            name: 'get_public_pages',
            description: 'Consulter les liens publics et informations de la boutique E-Digit Shop, sans modifier quoi que ce soit.',
            inputSchema: { type: 'object', properties: {}, additionalProperties: false },
            annotations: { readOnlyHint: true },
            async execute(_input, { signal } = {}) {
                const response = await fetch('/llms.txt', {
                    credentials: 'omit',
                    redirect: 'error',
                    signal,
                });
                if (!response.ok || !response.headers.get('Content-Type')?.startsWith('text/plain')) {
                    return { error: 'Informations publiques temporairement indisponibles.' };
                }
                return { content: [{ type: 'text', text: (await response.text()).slice(0, 8192) }] };
            },
        })).catch(() => { /* Do not disrupt browsing if WebMCP is disabled. */ });
    } catch {
        // User agents may expose the API without enabling tool registration.
    }
})();
