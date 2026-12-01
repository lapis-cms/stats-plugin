<?php

declare(strict_types=1);

namespace Lapis\Stats;

use Lapis\Database\Db;

use function array_column;
use function array_key_first;
use function array_sum;
use function substr;

/**
 * The numbers of a period, for the panel.
 *
 * @phpstan-type Row array{label: string, views: int, visitors: int}
 * @phpstan-type Numbers array{views: int, visitors: int, by: 'day'|'month', rows: list<Row>, pages: list<array{path: string, views: int}>, referrers: list<array{host: string, views: int}>}
 */
final readonly class Summary
{
    /** How many pages and referring sites the panel lists. */
    private const int TOP = 10;

    /** The database the counts are in. */
    public function __construct(
        private Db $db,
    ) {}

    /**
     * Totals, the views per day (7d, 30d) or per month (12m, all), the top pages and referring sites.
     *
     * @param '7d'|'30d'|'12m'|'all' $name
     *
     * @return Numbers
     */
    public function of(string $name, string $today): array
    {
        $period = Period::of($name, $today);
        $counted = $this->counted($period);

        // Every day or month of the period, a quiet one with 0 too ('all' from its first month).
        if ('all' === $name) {
            $period = $period->from(array_key_first($counted) ?? substr($today, offset: 0, length: 7));
        }

        $rows = [];

        foreach ($period->labels() as $label) {
            $rows[] = $counted[$label] ?? ['label' => $label, 'views' => 0, 'visitors' => 0];
        }

        return [
            'views' => array_sum(array_column($rows, 'views')),
            // A visitor is counted once a day: over a month, someone who came on 3 days is 3.
            'visitors' => array_sum(array_column($rows, 'visitors')),
            'by' => $period->by,
            'rows' => $rows,
            'pages' => $this->pages($period),
            'referrers' => $this->referrers($period),
        ];
    }

    /**
     * The days or months with visits.
     *
     * @return array<string, Row> label => row
     */
    private function counted(Period $period): array
    {
        // A month is the day's first seven characters (2026-11), on every database.
        $label = 'month' === $period->by ? 'SUBSTR(day, 1, 7)' : 'day';

        /** @var list<array{label: string, views: int|string, visitors: int|string}> $rows */
        $rows = $this->db->all(
            "SELECT {$label} AS label, SUM(views) AS views, SUM(visitors) AS visitors FROM stats_days WHERE day BETWEEN ? AND ? GROUP BY {$label} ORDER BY {$label}",
            [$period->from, $period->to],
        );
        $counted = [];

        // The databases give the sums as strings.
        foreach ($rows as $row) {
            $counted[$row['label']] = ['label' => $row['label'], 'views' => (int) $row['views'], 'visitors' => (int) $row['visitors']];
        }

        return $counted;
    }

    /**
     * The most viewed pages of the period.
     *
     * @return list<array{path: string, views: int}>
     */
    private function pages(Period $period): array
    {
        /** @var list<array{path: string, views: int|string}> $rows */
        $rows = $this->db->all(
            "SELECT path, SUM(views) AS views FROM stats_pages WHERE day BETWEEN ? AND ? GROUP BY path ORDER BY views DESC, path {$this->db->limit(self::TOP)}",
            [$period->from, $period->to],
        );
        $pages = [];

        foreach ($rows as $row) {
            $pages[] = ['path' => $row['path'], 'views' => (int) $row['views']];
        }

        return $pages;
    }

    /**
     * The sites most visitors of the period came from.
     *
     * @return list<array{host: string, views: int}>
     */
    private function referrers(Period $period): array
    {
        /** @var list<array{host: string, views: int|string}> $rows */
        $rows = $this->db->all(
            "SELECT host, SUM(views) AS views FROM stats_referrers WHERE day BETWEEN ? AND ? GROUP BY host ORDER BY views DESC, host {$this->db->limit(self::TOP)}",
            [$period->from, $period->to],
        );
        $referrers = [];

        foreach ($rows as $row) {
            $referrers[] = ['host' => $row['host'], 'views' => (int) $row['views']];
        }

        return $referrers;
    }
}
