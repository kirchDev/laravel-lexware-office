<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class PaymentDiscountConditions extends Record
{
    public function __construct(
        public ?Decimal $discountPercentage = null,
        public ?int $discountRange = null,
    ) {}
}
