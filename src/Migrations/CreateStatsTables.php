<?php

declare(strict_types=1);

namespace Lapis\Stats\Migrations;

use Override;
use Tempest\Database\MigratesUp;
use Tempest\Database\QueryStatement;
use Tempest\Database\QueryStatements\CompoundStatement;
use Tempest\Database\QueryStatements\CreateTableStatement;
use Tempest\Database\QueryStatements\UniqueStatement;

/**
 * The statistics: counts per day, per page and day, per referring site and
 * day, and the day's visitor hashes (deleted the next day). Released: never
 * edit it (Tempest checks its hash); a change is a new migration. The unique
 * keys are statements of their own: Tempest drops a CreateTableStatement's
 * unique() inside a CompoundStatement.
 */
final class CreateStatsTables implements MigratesUp
{
    /** Tempest's name for it. */
    public string $name = '2026_11_29_lapis_stats_tables';

    /** The four tables and their unique keys. */
    #[Override]
    public function up(): QueryStatement
    {
        return new CompoundStatement(
            new CreateTableStatement('stats_days')
                ->varchar('day', 10)
                ->integer('views', default: 0)
                ->integer('visitors', default: 0),
            new UniqueStatement('stats_days', ['day']),
            new CreateTableStatement('stats_pages')
                ->varchar('day', 10)
                ->varchar('path', 255)
                ->integer('views', default: 0),
            new UniqueStatement('stats_pages', ['day', 'path']),
            new CreateTableStatement('stats_referrers')
                ->varchar('day', 10)
                ->varchar('host', 255)
                ->integer('views', default: 0),
            new UniqueStatement('stats_referrers', ['day', 'host']),
            new CreateTableStatement('stats_seen')
                ->varchar('day', 10)
                ->varchar('hash', 64),
            new UniqueStatement('stats_seen', ['day', 'hash']),
        );
    }
}
