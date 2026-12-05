<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class Contact extends Record
{
    protected const array READ_ONLY = ['id', 'organizationId', 'archived'];

    public function __construct(
        public ContactRoles $roles,
        public int $version,
        public ?string $id = null,
        public ?string $organizationId = null,
        public ?Company $company = null,
        public ?Person $person = null,
        public ?ContactAddresses $addresses = null,
        public ?XRechnung $xRechnung = null,
        public ?EmailAddresses $emailAddresses = null,
        public ?PhoneNumbers $phoneNumbers = null,
        public ?string $note = null,
        public ?bool $archived = null,
    ) {}
}
