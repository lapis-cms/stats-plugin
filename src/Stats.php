<?php

declare(strict_types=1);

namespace Lapis\Stats;

use Lapis\Database\Db;
use Lapis\Routing\FileRouter;
use Lapis\Routing\RouteFile;
use Tempest\Cryptography\Signing\Signer;

use function date;
use function mb_strlen;
use function trim;

/**
 * Counts page views and the day's visitors, without cookies: a visitor is a
 * keyed hash of the day, the IP address and the browser, kept only for that
 * day (to count them once), never the address itself.
 *
 * @phpstan-import-type Numbers from Summary
 */
final readonly class Stats
{
    /** The longest path counted (the column's size). */
    private const int MAX_PATH = 255;

    /** The database, the router that knows the site's pages, the key of the visitor hashes, and the panel's numbers. */
    public function __construct(
        private Db $db,
        private FileRouter $router,
        private Signer $signer,
        private Summary $summary,
    ) {}

    /**
     * One page view. A path that is no page of the site is not counted (anyone can send one).
     *
     * @return bool whether it was counted
     */
    public function hit(string $path, string $referrer, ?string $ip, string $browser, ?string $day = null): bool
    {
        $path = '/' . trim($path, characters: '/');

        $page = $this->isPage($path);

        if (! $page) {
            return false;
        }

        $day ??= date('Y-m-d');
        $host = Referrer::host($referrer);
        $hash = $this->signer->sign("lapis-stats|{$day}|{$ip}|{$browser}")->value;
        $new = null === $this->db->first('SELECT 1 AS seen FROM stats_seen WHERE day = ? AND hash = ?', [$day, $hash]);

        $this->db->transaction(function () use ($day, $path, $host, $hash, $new): void {
            // Yesterday's visitors are counted: their hashes go.
            $this->db->run('DELETE FROM stats_seen WHERE day < ?', [$day]);

            if ($new) {
                $this->db->upsert('stats_seen', ['day' => $day, 'hash' => $hash], ['day', 'hash'], ['hash']);
            }

            $this->db->upsert(
                'stats_days',
                ['day' => $day, 'views' => 1, 'visitors' => $new ? 1 : 0],
                ['day'],
                [
                    'views' => ':old.views + 1',
                    'visitors' => ':old.visitors + :new.visitors',
                ],
            );
            $this->db->upsert('stats_pages', ['day' => $day, 'path' => $path, 'views' => 1], ['day', 'path'], ['views' => ':old.views + 1']);

            if ('' !== $host) {
                $this->db->upsert('stats_referrers', ['day' => $day, 'host' => $host, 'views' => 1], ['day', 'host'], ['views' => ':old.views + 1']);
            }
        });

        return true;
    }

    /**
     * A period's numbers up to $today (see Summary).
     *
     * @param '7d'|'30d'|'12m'|'all' $period
     *
     * @return Numbers
     */
    public function summary(string $period = '30d', ?string $today = null): array
    {
        return $this->summary->of($period, $today ?? date('Y-m-d'));
    }

    /** Whether a path is a page of the site (not a route file such as the hit endpoint itself). */
    private function isPage(string $path): bool
    {
        $resolved = mb_strlen($path) > self::MAX_PATH ? null : $this->router->resolve($path);
        $file = $resolved?->route?->file;

        return null !== $resolved && (null === $file || ! RouteFile::is($file));
    }
}
