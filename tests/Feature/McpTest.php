<?php

declare(strict_types=1);

use Lapis\Mcp\McpContext;
use Lapis\Mcp\McpServer;
use Lapis\Stats\Stats;

use function Tempest\Container\get;

it('registers the stats_summary tool in MCP tools/list including read-only mode', function () {
    $server = $this->container->get(McpServer::class);
    $roCtx = new McpContext(transport: 'stdio', readOnly: true);

    $response = json_decode(
        (string) $server->handleMessage((string) json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list']), $roCtx),
        associative: true,
    );

    $tools = array_column($response['result']['tools'], null, 'name');

    expect($tools)
        ->toHaveKey('stats_summary')
        ->and($tools['stats_summary']['annotations'])
        ->toMatchArray([
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
        ])
        ->and($tools['stats_summary']['inputSchema']['properties']['period']['enum'])
        ->toBe(['7d', '30d', '12m', 'all']);
});

it('returns visitor statistics from the stats_summary MCP tool', function () {
    $stats = get(Stats::class);
    $this->page('about', 'About');

    $stats->hit('/', 'google.com', '203.0.113.1', self::BROWSER, '2026-11-28');
    $stats->hit('/about', '', '203.0.113.1', self::BROWSER, '2026-11-28');
    $stats->hit('/', 'www.google.com', '203.0.113.2', self::BROWSER, '2026-11-29');

    $server = $this->container->get(McpServer::class);
    $call = static fn (array $args, ?McpContext $ctx = null): array => json_decode(
        (string) $server->handleMessage(
            (string) json_encode([
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'tools/call',
                'params' => ['name' => 'stats_summary', 'arguments' => $args],
            ]),
            $ctx,
        ),
        associative: true,
    )['result'];

    $result = $call(['period' => '30d', 'today' => '2026-11-29'], new McpContext(transport: 'stdio', readOnly: true));

    expect($result['isError'])
        ->toBeFalse()
        ->and($result['structuredContent'])
        ->toMatchArray([
            'views' => 3,
            'visitors' => 2,
            'by' => 'day',
            'pages' => [['path' => '/', 'views' => 2], ['path' => '/about', 'views' => 1]],
            'referrers' => [['host' => 'google.com', 'views' => 2]],
        ])
        ->and($result['structuredContent']['rows'])
        ->toHaveCount(30);

    $sevenDays = $call(['period' => '7d', 'today' => '2026-12-05']);
    expect($sevenDays['isError'])
        ->toBeFalse()
        ->and($sevenDays['structuredContent']['views'])
        ->toBe(1)
        ->and($sevenDays['structuredContent']['rows'])
        ->toHaveCount(7);

    $year = $call(['period' => '12m', 'today' => '2026-11-29']);
    expect($year['isError'])
        ->toBeFalse()
        ->and($year['structuredContent']['by'])
        ->toBe('month')
        ->and($year['structuredContent']['views'])
        ->toBe(3);
});

it('rejects unknown period and malformed today values in stats_summary', function () {
    $server = $this->container->get(McpServer::class);
    $call = static fn (array $args): array => json_decode(
        (string) $server->handleMessage((string) json_encode([
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => ['name' => 'stats_summary', 'arguments' => $args],
        ])),
        associative: true,
    )['result'];

    $badPeriod = $call(['period' => '90d']);
    expect($badPeriod['isError'])
        ->toBeTrue()
        ->and($badPeriod['content'][0]['text'])
        ->toContain('90d');

    $badToday = $call(['today' => 'not-a-date']);
    expect($badToday['isError'])
        ->toBeTrue()
        ->and($badToday['content'][0]['text'])
        ->toContain('YYYY-MM-DD');
});

it('exposes the lapis://stats/summary MCP resource', function () {
    $stats = get(Stats::class);
    $stats->hit('/', 'duckduckgo.com', '203.0.113.1', self::BROWSER);

    $server = $this->container->get(McpServer::class);
    $rpc = static fn (array $payload): array => json_decode(
        (string) $server->handleMessage((string) json_encode($payload)),
        associative: true,
    );

    $uris = array_column($rpc(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'resources/list'])['result']['resources'], 'uri');
    expect($uris)->toContain('lapis://stats/summary');

    $read = $rpc(['jsonrpc' => '2.0', 'id' => 2, 'method' => 'resources/read', 'params' => ['uri' => 'lapis://stats/summary']]);
    $content = $read['result']['contents'][0];
    $data = json_decode($content['text'], associative: true);

    expect($content['uri'])
        ->toBe('lapis://stats/summary')
        ->and($content['mimeType'])
        ->toBe('application/json')
        ->and($data)
        ->toMatchArray([
            'views' => 1,
            'visitors' => 1,
            'by' => 'day',
            'referrers' => [['host' => 'duckduckgo.com', 'views' => 1]],
        ]);
});
