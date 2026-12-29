<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class VoucherItem extends Record
{
    public function __construct(
        public Decimal $amount,
        public Decimal $taxAmount,
        public Decimal $taxRatePercent,
        public string $categoryId,
    ) {}
}
