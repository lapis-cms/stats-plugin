<?php

declare(strict_types=1);

namespace Lapis\Stats;

use Lapis\Plugins\Extend;
use Lapis\Plugins\Plugin;
use Override;

/**
 * Cookie-free visitor statistics: a tiny script on every page a visitor sees
 * tells /lapis-stats/hit which page it was, and More → Statistics shows the
 * last 30 days. No cookies, no stored IP addresses.
 */
final class StatsPlugin implements Plugin
{
    /** Where the hits go: the plugin's route file under this prefix. */
    public const string PREFIX = 'lapis-stats';

    /** The plugin's name: the key of `plugins:` in lapis.config.php. */
    #[Override]
    public function name(): string
    {
        return 'stats';
    }

    /** Its name in `./lapis plugins`. */
    #[Override]
    public function title(): string
    {
        return 'Statistics';
    }

    /** The hit endpoint (a route file) and the editor's Statistics panel. */
    #[Override]
    public function register(Extend $lapis): void
    {
        $lapis->pages(__DIR__ . '/../pages', prefix: self::PREFIX);
        $lapis->editorScript(__DIR__ . '/../editor/stats.js');
    }
}
