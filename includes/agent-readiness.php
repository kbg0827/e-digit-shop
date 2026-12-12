<?php

declare(strict_types=1);

namespace App\Support;

final class AgentReadiness
{
    public const SIGNAL = 'Content-Signal: search=yes, ai-train=no';

    public const LINK = '</llms.txt>; rel="describedby"; type="text/plain", </agent-home>; rel="alternate"; type="text/markdown"';

    public const LIMIT = 16384;

    private const VERSION = '2025-11-25';

    private const VERSIONS = [self::VERSION, '2025-06-18'];

    private const PAGES = [
        '/boutique' => 'Catalogue BZZWORLD',
        '/formations' => 'Formations digitales',
        '/livres-ebooks' => 'Livres et ebooks',
        '/consultations' => 'Consultations',
        '/a-propos' => 'À propos',
        '/contact' => 'Contact',
        '/livraison-retours' => 'Livraison et retours',
        '/conditions-vente' => 'Conditions de vente',
        '/conditions-utilisation' => 'Conditions d’utilisation',
    ];

    public static function markdown(string $base): string
    {
        $output = "# E-Digit Shop\n\n> Boutique de produits BZZWORLD, formations digitales, livres et consultations.\n\nLes prix varient selon le marché. Confirmez la disponibilité et les modalités de livraison avant de commander.\n\n## Pages publiques\n";
        foreach (self::PAGES as $path => $title) {
            $output .= "\n- [".$title.']('.rtrim($base, '/').$path.')';
        }

        return $output."\n";
    }

    public static function wantsMarkdown(?string $accept): bool
    {
        $weights = ['text/markdown' => null, 'text/html' => null];
        foreach (explode(',', $accept ?? '') as $entry) {
            $parts = array_map('trim', explode(';', strtolower($entry)));
            $type = array_shift($parts);
            if (! array_key_exists($type, $weights)) {
                continue;
            }
            $weight = 1.0;
            foreach ($parts as $parameter) {
                if (preg_match('/^q\s*=\s*(.*)$/D', $parameter, $match) === 1) {
                    $weight = preg_match('/^(?:0(?:\.\d{0,3})?|1(?:\.0{0,3})?)$/D', $match[1]) === 1 ? (float) $match[1] : 0.0;
                }
            }
            $weights[$type] = max($weights[$type] ?? 0.0, $weight);
        }

        return ($weights['text/markdown'] ?? 0) > 0 && $weights['text/markdown'] >= ($weights['text/html'] ?? 0);
    }

    public static function card(string $base): array
    {
        return [
            '$schema' => 'https://static.modelcontextprotocol.io/schemas/v1/server-card.schema.json',
            'name' => 'com.e-digitshop/public-pages',
            'version' => '1.0.0',
            'description' => 'Orientation dans les pages publiques E-Digit Shop, en lecture seule.',
            'remotes' => [[
                'type' => 'streamable-http',
                'url' => rtrim($base, '/').'/mcp',
                'supportedProtocolVersions' => self::VERSIONS,
            ]],
            'capabilities' => ['tools' => (object) []],
        ];
    }

    /** Only editorially verified dates of significant changes should be supplied. */
    public static function lastmod(string $path, string $json): string
    {
        $map = json_decode($json, true);
        $value = is_array($map) ? ($map[$path] ?? null) : null;
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) !== 1 || $value > gmdate('Y-m-d')) {
            return '';
        }
        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year) ? '<lastmod>'.$value.'</lastmod>' : '';
    }

    /** @return list<string> */
    public static function profiles(string $json): array
    {
        $links = json_decode($json, true);
        $result = [];
        foreach (is_array($links) ? array_slice($links, 0, 10) : [] as $link) {
            if (! is_string($link) || ! filter_var($link, FILTER_VALIDATE_URL)) {
                continue;
            }
            $url = parse_url($link);
            if (($url['scheme'] ?? '') === 'https' && ! isset($url['user']) && ! isset($url['pass']) && ! empty($url['path']) && $url['path'] !== '/') {
                $result[] = $link;
            }
        }

        return array_values(array_unique($result));
    }

    /** @return array{int, ?array} */
    public static function rpc(string $base, ?string $origin, ?string $version, string $type, string $raw): array
    {
        if ($origin !== null && $origin !== rtrim($base, '/')) {
            return [403, null];
        }
        if (strlen($raw) > self::LIMIT) {
            return [413, null];
        }
        if (strtolower(trim(explode(';', $type, 2)[0])) !== 'application/json') {
            return [415, null];
        }
        if ($version !== null && ! in_array($version, self::VERSIONS, true)) {
            return self::error(null, -32600, 'Unsupported MCP protocol version', 400);
        }
        try {
            $request = json_decode($raw, false, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return self::error(null, -32700, 'Parse error', 400);
        }
        if (! is_object($request) || ($request->jsonrpc ?? null) !== '2.0' || ! is_string($request->method ?? null)) {
            return self::error(null, -32600, 'Invalid request', 400);
        }
        if (! property_exists($request, 'id')) {
            return [202, null];
        }
        $id = $request->id;
        if (! is_int($id) && ! is_string($id)) {
            return self::error(null, -32600, 'Invalid request ID', 400);
        }
        if (isset($request->params) && ! is_object($request->params)) {
            return self::error($id, -32602, 'Invalid params');
        }
        $method = $request->method;
        if ($method === 'initialize') {
            $requested = $request->params->protocolVersion ?? null;
            $result = [
                'protocolVersion' => in_array($requested, self::VERSIONS, true) ? $requested : self::VERSION,
                'capabilities' => ['tools' => (object) []],
                'serverInfo' => ['name' => 'e-digitshop', 'version' => '1.0.0'],
            ];
        } elseif ($method === 'ping') {
            $result = (object) [];
        } elseif ($method === 'tools/list') {
            $result = ['tools' => [[
                'name' => 'get_public_pages',
                'description' => 'Liste les pages publiques d’E-Digit Shop.',
                'inputSchema' => ['type' => 'object', 'properties' => (object) [], 'additionalProperties' => false],
                'annotations' => ['readOnlyHint' => true],
            ]]];
        } elseif ($method === 'tools/call') {
            $args = $request->params->arguments ?? (object) [];
            if (($request->params->name ?? null) !== 'get_public_pages' || ! is_object($args) || get_object_vars($args) !== []) {
                return self::error($id, -32602, 'Unknown tool or unexpected arguments');
            }
            $result = ['content' => [['type' => 'text', 'text' => self::markdown($base)]]];
        } else {
            return self::error($id, -32601, 'Method not found');
        }

        return [200, ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result]];
    }

    private static function error(int|string|null $id, int $code, string $message, int $status = 200): array
    {
        return [$status, ['jsonrpc' => '2.0', 'id' => $id, 'error' => compact('code', 'message')]];
    }
}
