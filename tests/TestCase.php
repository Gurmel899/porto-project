<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $config = $app->make('config');

        // Called before RefreshDatabase hooks. Fail closed if a cached or exported config points to live services.
        if (! $app->environment('testing') || $config->get('database.default') !== 'sqlite'
            || $config->get('database.connections.sqlite.database') !== ':memory:'
            || filled($config->get('database.connections.sqlite.url'))
            || $config->get('mail.default') !== 'array'
            || $config->get('cache.default') !== 'array'
            || $config->get('session.driver') !== 'array'
            || $config->get('queue.default') !== 'sync') {
            throw new RuntimeException('Unsafe test configuration: isolated SQLite memory, array mail/cache/session, sync queue and testing environment required.');
        }

        return $app;
    }
}
