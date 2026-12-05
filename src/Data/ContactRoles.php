<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class ContactRoles extends Record
{
    public function __construct(
        public ?ContactRole $customer = null,
        public ?ContactRole $vendor = null,
    ) {}
}
