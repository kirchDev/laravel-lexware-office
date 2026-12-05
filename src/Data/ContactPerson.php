<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class ContactPerson extends Record
{
    public function __construct(
        public string $lastName,
        public ?string $salutation = null,
        public ?string $firstName = null,
        public ?bool $primary = null,
        public ?string $emailAddress = null,
        public ?string $phoneNumber = null,
    ) {}
}
