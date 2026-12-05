<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Enums\LeadingPrice;

final readonly class ArticlePrice extends Record
{
    public function __construct(
        public LeadingPrice $leadingPrice,
        public Decimal $taxRate,
        public ?Decimal $netPrice = null,
        public ?Decimal $grossPrice = null,
    ) {}
}
