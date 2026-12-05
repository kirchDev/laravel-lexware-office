<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class Address extends Record
{
    protected const array READ_ONLY = ['contactPerson'];

    public function __construct(
        public ?string $name = null,
        public ?string $contactId = null,
        public ?string $supplement = null,
        public ?string $street = null,
        public ?string $zip = null,
        public ?string $city = null,
        public ?string $countryCode = null,
        public ?string $contactPerson = null,
    ) {}
}
