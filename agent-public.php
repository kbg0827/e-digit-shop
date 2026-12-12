<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/agent-readiness.php';
require_once __DIR__ . '/includes/seo.php';

use App\Support\AgentReadiness;

$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($path === '/mcp') {
    header('Cache-Control: no-store');
    if ($method !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit;
    }
    [$status, $response] = AgentReadiness::rpc(
        edigit_url('/'),
        $_SERVER['HTTP_ORIGIN'] ?? null,
        $_SERVER['HTTP_MCP_PROTOCOL_VERSION'] ?? null,
        $_SERVER['CONTENT_TYPE'] ?? '',
        (string) file_get_contents('php://input', false, null, 0, AgentReadiness::LIMIT + 1),
    );
    http_response_code($status);
    if ($response !== null) {
        header('Content-Type: application/json; charset=utf-8');
        echo edigit_json_ld($response);
    }
    exit;
}

if (! in_array($method, ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}

if (in_array($path, ['/mcp/server-card', '/.well-known/mcp/server-card.json'], true)) {
    header('Content-Type: application/json; charset=utf-8');
    echo edigit_json_ld(AgentReadiness::card(edigit_url('/')));
    exit;
}

if (in_array($path, ['/llms.txt', '/agent-home'], true)) {
    header('Content-Type: ' . ($path === '/llms.txt' ? 'text/plain' : 'text/markdown') . '; charset=utf-8');
    echo AgentReadiness::markdown(edigit_url('/'));
    exit;
}

http_response_code(404);
