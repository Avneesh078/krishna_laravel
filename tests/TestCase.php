<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Feature tests empty the database they run against. A cached config (php artisan
     * config:cache) ignores phpunit.xml and would point them at the real shop database,
     * so refuse to run unless the database name ends in "_test".
     */
    protected function setUpTraits()
    {
        $connection = config('database.default');
        $database = (string) config("database.connections.{$connection}.database");
        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Tests refused to run against the database \"{$database}\": they would erase it. "
                .'Run "php artisan config:clear" and try again (tests use krishna_store_test).'
            );
        }

        return parent::setUpTraits();
    }
}
