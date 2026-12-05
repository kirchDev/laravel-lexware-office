<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class XRechnung extends Record
{
    public function __construct(
        public ?string $buyerReference = null,
        public ?string $vendorNumberAtCustomer = null,
    ) {}
}
