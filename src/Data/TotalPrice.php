<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class TotalPrice extends Record
{
    protected const array READ_ONLY = ['totalNetAmount', 'totalGrossAmount', 'totalTaxAmount'];

    public function __construct(
        public string $currency,
        public ?Decimal $totalNetAmount = null,
        public ?Decimal $totalGrossAmount = null,
        public ?Decimal $totalTaxAmount = null,
        public ?Decimal $totalDiscountAbsolute = null,
        public ?Decimal $totalDiscountPercentage = null,
    ) {}
}
