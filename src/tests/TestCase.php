<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Os testes não precisam do manifest do Vite; sem isso, qualquer
        // layout que use @vite falharia em CI antes do build do frontend.
        $this->withoutVite();
    }

    protected function setUpTraits()
    {
        $this->guardAgainstUnsafeTestDatabase();

        parent::setUpTraits();
    }

    private function guardAgainstUnsafeTestDatabase(): void
    {
        $connection = config('database.default');
        $driver = config("database.connections.{$connection}.driver");

        if ($driver !== 'mysql') {
            return;
        }

        $database = config("database.connections.{$connection}.database");

        if ($database !== 'animedoro_test') {
            $this->fail(
                "Tests refused to run against the [{$database}] database. ".
                'Use the [animedoro_test] database.'
            );
        }
    }
}
