<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Support\ListOf;

/** The collection returns a subset of the fields. Read a single template for the rest. */
final readonly class RecurringTemplate extends Record
{
    /**
     * @param  list<LineItem>|null  $lineItems
     * @param  list<TaxAmount>|null  $taxAmounts
     */
    public function __construct(
        public string $id,
        public string $organizationId,
        public string $createdDate,
        public string $updatedDate,
        public Address $address,
        public TotalPrice $totalPrice,
        public RecurringTemplateSettings $recurringTemplateSettings,
        public ?int $version = null,
        public ?string $language = null,
        public ?bool $archived = null,
        #[ListOf(LineItem::class)] public ?array $lineItems = null,
        #[ListOf(TaxAmount::class)] public ?array $taxAmounts = null,
        public ?TaxConditions $taxConditions = null,
        public ?PaymentConditions $paymentConditions = null,
        public ?string $title = null,
        public ?string $introduction = null,
        public ?string $remark = null,
    ) {}
}
