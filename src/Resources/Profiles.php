<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use KirchDev\LexwareOffice\Data\Profile;

final readonly class Profiles extends Resource
{
    protected const string PATH = 'profile';

    public function get(): Profile
    {
        return $this->http->json('GET', self::PATH)->record(Profile::class);
    }
}
