<?php

declare(strict_types=1);

namespace Lapis\Stats;

use function date;
use function in_array;
use function strtotime;
use function substr;

/** A period of the statistics panel: its first and last day, and whether it is shown by day or by month. */
final readonly class Period
{
    /** The periods the panel offers, the shortest first. */
    public const array NAMES = ['7d', '30d', '12m', 'all'];

    /**
     * @param 'day'|'month' $by
     */
    private function __construct(
        public string $from,
        public string $to,
        public string $by,
    ) {}

    /**
     * The period up to $today; 'all' starts in the year 0, Summary starts it at the first month counted.
     *
     * @param '7d'|'30d'|'12m'|'all' $name
     */
    public static function of(string $name, string $today): self
    {
        $from = match ($name) {
            '7d' => date('Y-m-d', (int) strtotime("{$today} -6 days")),
            '12m' => date('Y-m-01', (int) strtotime(substr($today, offset: 0, length: 7) . '-01 -11 months')),
            'all' => '0000-00-00',
            default => date('Y-m-d', (int) strtotime("{$today} -29 days")),
        };

        return new self($from, $today, in_array($name, ['12m', 'all'], strict: true) ? 'month' : 'day');
    }

    /** The same period from another first day (or month). */
    public function from(string $from): self
    {
        return new self($from, $this->to, $this->by);
    }

    /**
     * Each day (2026-11-29) or month (2026-11) of the period.
     *
     * @return list<string>
     */
    public function labels(): array
    {
        $month = 'month' === $this->by;
        $at = (int) strtotime($month ? substr($this->from, offset: 0, length: 7) . '-01' : $this->from);
        $end = $month ? substr($this->to, offset: 0, length: 7) : $this->to;
        $labels = [];
        $label = date($month ? 'Y-m' : 'Y-m-d', $at);

        while ($label <= $end) {
            $labels[] = $label;
            $at = (int) strtotime($month ? '+1 month' : '+1 day', $at);
            $label = date($month ? 'Y-m' : 'Y-m-d', $at);
        }

        return $labels;
    }
}
