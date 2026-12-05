<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Enums\LineItemType;
use KirchDev\LexwareOffice\Support\ListOf;

final readonly class LineItem extends Record
{
    protected const array READ_ONLY = ['lineItemAmount'];

    /**
     * @param  list<LineItem>|null  $subItems
     */
    public function __construct(
        public LineItemType $type,
        public ?string $name = null,
        public ?string $description = null,
        public ?string $id = null,
        public ?Decimal $quantity = null,
        public ?string $unitName = null,
        public ?UnitPrice $unitPrice = null,
        public ?Decimal $discountPercentage = null,
        public ?Decimal $lineItemAmount = null,
        #[ListOf(LineItem::class)] public ?array $subItems = null,
        public ?bool $optional = null,
        public ?bool $alternative = null,
    ) {}
}
