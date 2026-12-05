<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class UnitPrice extends Record
{
    public function __construct(
        public string $currency,
        public ?Decimal $netAmount = null,
        public ?Decimal $grossAmount = null,
        public ?Decimal $taxRatePercentage = null,
    ) {}
}
