<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use InvalidArgumentException;
use KirchDev\LexwareOffice\Support\Transport;

abstract readonly class Resource
{
    protected const string PATH = '';

    public function __construct(protected Transport $http) {}

    protected function path(string $id): string
    {
        return static::PATH.'/'.self::uuid($id);
    }

    protected static function uuid(string $id): string
    {
        if (! preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/iD', $id)) {
            throw new InvalidArgumentException('Expected a resource UUID.');
        }

        return $id;
    }
}
