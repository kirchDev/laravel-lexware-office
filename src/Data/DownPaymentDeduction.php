<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class DownPaymentDeduction extends Record
{
    public function __construct(
        public string $id,
        public ?string $voucherType = null,
        public ?string $title = null,
        public ?string $voucherNumber = null,
        public ?string $voucherDate = null,
        public ?Decimal $receivedGrossAmount = null,
        public ?Decimal $receivedNetAmount = null,
        public ?Decimal $receivedTaxAmount = null,
        public ?Decimal $taxRatePercentage = null,
    ) {}
}
