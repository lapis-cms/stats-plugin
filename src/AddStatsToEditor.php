<?php

declare(strict_types=1);

namespace Lapis\Stats;

use Lapis\Events\EditorStateBuilding;
use Tempest\EventBus\EventHandler;

/** Every period of the editor's Statistics panel (lapis.plugin('stats')): a few small queries, no endpoint. */
final readonly class AddStatsToEditor
{
    /** The counts. */
    public function __construct(
        private Stats $stats,
    ) {}

    /** Hands every period to the editor, for the Statistics panel. */
    #[EventHandler]
    public function __invoke(EditorStateBuilding $event): void
    {
        $periods = [];

        foreach (Period::NAMES as $period) {
            $periods[$period] = $this->stats->summary($period);
        }

        $event->plugin('stats', ['periods' => $periods]);
    }
}
