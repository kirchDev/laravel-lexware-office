<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Enums\PaymentItemType;

final readonly class PaymentItem extends Record
{
    public function __construct(
        public PaymentItemType $paymentItemType,
        public string $postingDate,
        public Decimal $amount,
        public string $currency,
    ) {}
}
