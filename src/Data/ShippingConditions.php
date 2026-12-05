<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Enums\ShippingType;

final readonly class ShippingConditions extends Record
{
    public function __construct(
        public ShippingType $shippingType,
        public ?string $shippingDate = null,
        public ?string $shippingEndDate = null,
    ) {}
}
