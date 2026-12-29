<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class PaymentCondition extends Record
{
    public function __construct(
        public string $id,
        public bool $organizationDefault,
        public string $paymentTermLabelTemplate,
        public int $paymentTermDuration,
        public ?PaymentDiscountConditions $paymentDiscountConditions = null,
    ) {}
}
