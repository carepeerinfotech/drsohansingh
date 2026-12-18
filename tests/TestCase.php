<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * RefreshDatabase runs migrate:fresh, which drops every table on whatever
     * connection is configured. phpunit.xml points that at an in-memory SQLite
     * database, but a cached config (bootstrap/cache/config.php, written by
     * `php artisan config:cache`) is loaded in preference to those env values
     * and silently aims the suite at the real development database instead.
     *
     * Refusing to run beats dropping it, so the suite stops here and says what
     * to clear.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || ! in_array($database, [':memory:', ''], true)) {
            throw new RuntimeException(
                "Tests are pointed at the {$connection} database \"{$database}\", not in-memory SQLite. ".
                'Run `php artisan config:clear` — a cached config overrides phpunit.xml, and RefreshDatabase would drop this database.',
            );
        }
    }
}
