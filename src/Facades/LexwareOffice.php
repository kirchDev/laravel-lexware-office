<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Facades;

use Illuminate\Support\Facades\Facade;
use KirchDev\LexwareOffice\Client;

/** @mixin Client */
final class LexwareOffice extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Client::class;
    }
}
