<?php

// POST /lapis-stats/hit: one page view, from the script AddStatsBeacon puts on every page.
use Lapis\Routing\Post;
use Lapis\Stats\Stats;
use Tempest\Http\Request;

return #[Post] function (Request $request): void {
    $body = $request->body;
    $path = $body['p'] ?? '';
    $referrer = $body['r'] ?? '';
    $browser = $request->headers->get('user-agent') ?? '';

    if (is_string($path) && is_string($referrer) && is_string($browser)) {
        \Tempest\Container\get(Stats::class)->hit($path, $referrer, $request->ip?->toString(), $browser);
    }
};
