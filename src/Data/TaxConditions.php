<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Enums\TaxSubType;
use KirchDev\LexwareOffice\Enums\TaxType;

final readonly class TaxConditions extends Record
{
    public function __construct(
        public TaxType $taxType,
        public ?TaxSubType $taxSubType = null,
        public ?string $taxTypeNote = null,
    ) {}
}
