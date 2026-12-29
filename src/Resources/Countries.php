<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use KirchDev\LexwareOffice\Data\Country;

final readonly class Countries extends Resource
{
    protected const string PATH = 'countries';

    /** @return list<Country> */
    public function list(): array
    {
        return $this->http->list(self::PATH, Country::class);
    }
}
