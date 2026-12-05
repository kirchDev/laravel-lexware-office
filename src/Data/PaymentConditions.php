<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class PaymentConditions extends Record
{
    protected const array READ_ONLY = ['paymentTermLabelTemplate'];

    public function __construct(
        public ?string $paymentTermLabel = null,
        public ?string $paymentTermLabelTemplate = null,
        public ?int $paymentTermDuration = null,
        public ?PaymentDiscountConditions $paymentDiscountConditions = null,
    ) {}
}
