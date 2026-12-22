<?php

declare(strict_types=1);

namespace Lapis\Stats;

use Lapis\Events\McpRegistering;
use Lapis\Mcp\McpException;
use Lapis\Mcp\McpResource;
use Lapis\Mcp\McpTool;
use Tempest\EventBus\EventHandler;

use function array_key_exists;
use function is_string;
use function json_encode;
use function preg_match;

use const JSON_PRETTY_PRINT;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * Exposes visitor statistics to Lapis's MCP server via a read-only
 * `stats_summary` tool and a `lapis://stats/summary` JSON resource.
 *
 * @phpstan-import-type Numbers from Summary
 * @internal
 */
final readonly class AddStatsMcp
{
    /** The statistics service. */
    public function __construct(
        private Stats $stats,
    ) {}

    /** Registers the statistics MCP tool and resource. */
    #[EventHandler]
    public function __invoke(McpRegistering $event): void
    {
        $event->tool(new McpTool(
            name: 'stats_summary',
            description: 'Returns cookie-free visitor statistics (total views, daily visitors, per-day or per-month series, top pages, and top referrers) for a period.',
            properties: [
                'period' => [
                    'type' => 'string',
                    'enum' => Period::NAMES,
                    'description' => 'Reporting period: 7d, 30d (default), 12m, or all.',
                ],
                'today' => [
                    'type' => 'string',
                    'description' => 'Optional reference end date in YYYY-MM-DD format (defaults to today).',
                ],
            ],
            required: [],
            handler: $this->summary(...),
            readOnly: true,
            destructive: false,
            idempotent: true,
        ));

        $event->resource(new McpResource(
            uri: 'lapis://stats/summary',
            name: 'Visitor Statistics (30 days)',
            description: 'Cookie-free visitor statistics summary for the last 30 days: totals, daily views and visitors, top pages, and top referrers.',
            reader: $this->resourceSummary(...),
            mimeType: 'application/json',
        ));
    }

    /**
     * Executes the `stats_summary` MCP tool.
     *
     * @param array<string, mixed> $args
     * @return Numbers
     * @throws McpException when period or today is invalid
     */
    private function summary(array $args): array
    {
        /** @var mixed $rawPeriod */
        $rawPeriod = array_key_exists('period', $args) ? $args['period'] : null;

        $period = match ($rawPeriod) {
            null, '30d' => '30d',
            '7d' => '7d',
            '12m' => '12m',
            'all' => 'all',
            default => throw McpException::tool(
                is_string($rawPeriod)
                    ? "Invalid period '{$rawPeriod}': expected one of 7d, 30d, 12m, all."
                    : "Argument 'period' must be one of: 7d, 30d, 12m, all.",
            ),
        };

        $today = $this->parseToday($args);

        return $this->stats->summary($period, $today);
    }

    /**
     * Parses the optional `today` (YYYY-MM-DD) argument.
     *
     * @param array<string, mixed> $args
     * @throws McpException when today is not a valid YYYY-MM-DD date string
     */
    private function parseToday(array $args): ?string
    {
        if (! array_key_exists('today', $args) || null === $args['today']) {
            return null;
        }

        if (! is_string($args['today'])) {
            throw McpException::tool("Argument 'today' must be a date string in YYYY-MM-DD format.");
        }

        $valid = 1 === preg_match('/^\d{4}-\d{2}-\d{2}$/', $args['today']);

        if (! $valid) {
            throw McpException::tool("Argument 'today' must be a date string in YYYY-MM-DD format.");
        }

        return $args['today'];
    }

    /** Returns the 30-day statistics summary as formatted UTF-8 JSON. */
    private function resourceSummary(): string
    {
        return (string) json_encode($this->stats->summary('30d'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
