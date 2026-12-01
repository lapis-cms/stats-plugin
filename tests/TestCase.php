<?php

declare(strict_types=1);

namespace Lapis\Stats\Tests;

use Lapis\Testing\LapisTestCase;

/** The tests run on a small site (tests/site, the starter site) with this plugin installed. */
abstract class TestCase extends LapisTestCase
{
    /** The small site the tests run on. */
    protected ?string $siteRoot = __DIR__ . '/site';

    /** The browser the tests' visits come from. */
    protected const string BROWSER = 'Mozilla/5.0 (test)';
}
