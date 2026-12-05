<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Tests;

abstract class WebhookTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('lexware-office.webhook_enabled', true);
        $app['config']->set('lexware-office.webhook_path', 'hooks/accounting');
    }
}
