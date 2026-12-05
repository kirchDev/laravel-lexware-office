<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Support\ListOf;

final readonly class Company extends Record
{
    /**
     * @param  list<ContactPerson>|null  $contactPersons
     */
    public function __construct(
        public string $name,
        public ?string $taxNumber = null,
        public ?string $vatRegistrationId = null,
        public ?bool $allowTaxFreeInvoices = null,
        #[ListOf(ContactPerson::class)] public ?array $contactPersons = null,
    ) {}
}
