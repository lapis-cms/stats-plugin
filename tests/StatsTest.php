<?php

declare(strict_types=1);

use Lapis\Database\Db;
use Lapis\Stats\AddStatsBeacon;
use Lapis\Stats\Stats;

use function Tempest\Container\get;

it('is discovered by Lapis', function () {
    $this->assertPluginLoaded('stats');
});

it('puts the counting script on pages for visitors, not for editors', function () {
    expect($this->visit('/')->assertOk()->body)->toContain(AddStatsBeacon::SCRIPT . '</body>');

    $this->actingAsEditor();
    expect($this->visit('/')->body)->not->toContain('lapis-stats/hit');
});

it('counts views, each visitor once a day, and where they came from', function () {
    $stats = get(Stats::class);
    $this->page('about', 'About');

    expect($stats->hit('/', 'google.com', '203.0.113.1', self::BROWSER, '2026-11-28'))->toBeTrue();
    $stats->hit('/about', '', '203.0.113.1', self::BROWSER, '2026-11-28');
    $stats->hit('/', 'www.google.com', '203.0.113.2', self::BROWSER, '2026-11-28');
    $stats->hit('/', '', '203.0.113.1', self::BROWSER, '2026-11-29');

    $month = $stats->summary('30d', '2026-11-29');

    expect($month)
        ->toMatchArray([
            'views' => 4,
            'visitors' => 3,
            'by' => 'day',
            'pages' => [['path' => '/', 'views' => 3], ['path' => '/about', 'views' => 1]],
            'referrers' => [['host' => 'google.com', 'views' => 2]],
        ])
        ->and($month['rows'])
        ->toHaveCount(30)
        ->and($month['rows'][0])
        ->toBe(['label' => '2026-10-31', 'views' => 0, 'visitors' => 0])
        ->and(array_slice($month['rows'], -2))
        ->toBe([['label' => '2026-11-28', 'views' => 3, 'visitors' => 2], ['label' => '2026-11-29', 'views' => 1, 'visitors' => 1]])
        ->and($stats->summary('7d', '2026-12-05')['views'])
        ->toBe(1);
});

it('adds up months for the last 12 months and since the start', function () {
    $stats = get(Stats::class);

    $stats->hit('/', '', '203.0.113.1', self::BROWSER, '2025-06-15');
    $stats->hit('/', '', '203.0.113.1', self::BROWSER, '2026-10-01');
    $stats->hit('/', '', '203.0.113.2', self::BROWSER, '2026-10-31');
    $stats->hit('/', '', '203.0.113.1', self::BROWSER, '2026-11-29');

    $year = $stats->summary('12m', '2026-11-29');
    expect($year['by'])
        ->toBe('month')
        ->and(array_column($year['rows'], 'label'))
        ->toBe(['2025-12', '2026-01', '2026-02', '2026-03', '2026-04', '2026-05', '2026-06', '2026-07', '2026-08', '2026-09', '2026-10', '2026-11'])
        ->and(array_slice($year['rows'], -2))
        ->toBe([['label' => '2026-10', 'views' => 2, 'visitors' => 2], ['label' => '2026-11', 'views' => 1, 'visitors' => 1]])
        ->and($year['views'])
        ->toBe(3);

    $all = $stats->summary('all', '2026-11-29');
    expect($all['rows'])
        ->toHaveCount(18)
        ->and($all['rows'][0])
        ->toBe(['label' => '2025-06', 'views' => 1, 'visitors' => 1])
        ->and($all['views'])
        ->toBe(4);
});

it('keeps no IP address, and a day\'s visitor hashes only until the next day', function () {
    $stats = get(Stats::class);
    $db = get(Db::class);

    $stats->hit('/', '', '203.0.113.1', self::BROWSER, '2026-11-28');
    $stats->hit('/', '', '203.0.113.1', self::BROWSER, '2026-11-29');

    $seen = $db->all('SELECT day, hash FROM stats_seen');
    expect($seen)
        ->toHaveCount(1)
        ->and($seen[0]['day'])
        ->toBe('2026-11-29')
        ->and(json_encode($db->all('SELECT * FROM stats_seen')) . json_encode($db->all('SELECT * FROM stats_days')))
        ->not->toContain('203.0.113');
});

it('counts only pages of the site', function () {
    $stats = get(Stats::class);

    expect($stats->hit('/no-such-page', '', null, self::BROWSER))
        ->toBeFalse()
        ->and($stats->hit('/lapis-stats/hit', '', null, self::BROWSER))
        ->toBeFalse()
        ->and($stats->hit('/' . str_repeat('a', times: 300), '', null, self::BROWSER))
        ->toBeFalse()
        ->and($stats->hit('/', '<script>', null, self::BROWSER))
        ->toBeTrue()
        ->and($stats->summary()['referrers'])
        ->toBeEmpty();
});

it('takes the hit the script sends', function () {
    $this->http
        ->post('/lapis-stats/hit', ['p' => '/', 'r' => 'duckduckgo.com'], headers: ['Content-Type' => 'application/json', 'User-Agent' => self::BROWSER])
        ->assertStatus(Tempest\Http\Status::NO_CONTENT);
    $this->http->post('/lapis-stats/hit', ['p' => ['/'], 'r' => 1], headers: ['Content-Type' => 'application/json']);

    expect(get(Stats::class)->summary())->toMatchArray(['views' => 1, 'visitors' => 1, 'referrers' => [['host' => 'duckduckgo.com', 'views' => 1]]]);
});

it('hands every period to the editor', function () {
    get(Stats::class)->hit('/', '', '203.0.113.1', self::BROWSER);
    $this->actingAsEditor();

    $periods = $this->editorState('/')['plugins']['stats']['periods'];
    expect(array_keys($periods))
        ->toBe(['7d', '30d', '12m', 'all'])
        ->and(array_column($periods, 'views'))
        ->toBe([1, 1, 1, 1])
        ->and($periods['12m']['by'])
        ->toBe('month');
});
