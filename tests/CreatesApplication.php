<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use RuntimeException;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        if (! $app->environment('testing') || ! str_ends_with($app['db']->connection()->getDatabaseName(), '_test')) {
            throw new RuntimeException('Set APP_ENV=testing and select a dedicated database ending in _test.');
        }

        return $app;
    }
}
