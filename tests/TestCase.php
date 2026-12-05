<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Tests;

use Illuminate\Support\Facades\Http;
use KirchDev\LexwareOffice\LexwareOfficeServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [LexwareOfficeServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('lexware-office.api_key', 'fixture-token');
        $app['config']->set('lexware-office.requests_per_second', 0);
        $app['config']->set('cache.default', 'array');
    }

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }
}
