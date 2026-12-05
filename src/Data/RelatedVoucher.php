<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class RelatedVoucher extends Record
{
    public function __construct(
        public string $id,
        public ?string $voucherNumber = null,
        public ?string $voucherType = null,
    ) {}
}
