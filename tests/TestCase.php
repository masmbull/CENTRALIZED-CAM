<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Release every open connection so the SQLite file can be recreated on Windows.
        $this->app->make('db')->disconnect();

        $path = database_path('testing.sqlite');

        for ($i = 0; $i < 5; $i++) {
            if (file_exists($path)) {
                @unlink($path);
            }
            if (!file_exists($path)) {
                break;
            }
            usleep(250000); // 250ms
        }

        touch($path);

        $this->artisan('migrate', ['--database' => 'sqlite'])->run();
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
