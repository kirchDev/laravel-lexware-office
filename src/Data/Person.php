<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class Person extends Record
{
    public function __construct(
        public string $lastName,
        public ?string $firstName = null,
        public ?string $salutation = null,
    ) {}
}
