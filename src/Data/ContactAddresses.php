<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Support\ListOf;

final readonly class ContactAddresses extends Record
{
    /**
     * @param  list<Address>|null  $billing
     * @param  list<Address>|null  $shipping
     */
    public function __construct(
        #[ListOf(Address::class)] public ?array $billing = null,
        #[ListOf(Address::class)] public ?array $shipping = null,
    ) {}
}
