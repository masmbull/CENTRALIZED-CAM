<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Release any open connections before recreating the in-memory SQLite schema.
        $this->app->make('db')->disconnect();

        // migrate:fresh drops all tables then migrates, which is required because
        // :memory: SQLite persists for the lifetime of the PHPUnit process.
        $this->artisan('migrate:fresh', ['--database' => 'sqlite', '--force' => true])->run();
    }

    protected function tearDown(): void
    {
        try {
            $this->app->make('db')->disconnect();
        } catch (\Throwable $e) {
            // ignore
        }

        parent::tearDown();
    }
}
