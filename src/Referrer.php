<?php

declare(strict_types=1);

namespace Lapis\Stats;

use function mb_strlen;
use function preg_match;
use function str_starts_with;
use function strtolower;
use function substr;
use function trim;

/** Where a visitor came from. */
final class Referrer
{
    /** The longest host stored. */
    private const int MAX = 255;

    /** The host of a referring address, without "www." ("" for none or an odd one). */
    public static function host(string $referrer): string
    {
        $referrer = strtolower(trim($referrer));

        if ('' === $referrer || mb_strlen($referrer) > self::MAX) {
            return '';
        }

        $host = str_starts_with($referrer, 'www.') ? substr($referrer, offset: 4) : $referrer;
        $valid = preg_match('/^[a-z0-9.-]+(:\d+)?$/', $host);

        return 1 === $valid ? $host : '';
    }
}
