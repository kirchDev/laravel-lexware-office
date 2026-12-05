<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class TaxAmount extends Record
{
    public function __construct(
        public Decimal $taxRatePercentage,
        public Decimal $taxAmount,
        public Decimal $netAmount,
    ) {}
}
