<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Enums\ElectronicDocumentProfile;
use KirchDev\LexwareOffice\Enums\VoucherStatus;
use KirchDev\LexwareOffice\Support\ListOf;

final readonly class Dunning extends Record
{
    protected const array READ_ONLY = ['id', 'organizationId', 'createdDate', 'updatedDate', 'version', 'archived', 'voucherStatus', 'electronicDocumentProfile', 'taxAmounts', 'relatedVouchers'];

    /**
     * @param  list<LineItem>  $lineItems
     * @param  list<TaxAmount>|null  $taxAmounts
     * @param  list<RelatedVoucher>|null  $relatedVouchers
     */
    public function __construct(
        public string $voucherDate,
        public Address $address,
        #[ListOf(LineItem::class)] public array $lineItems,
        public TotalPrice $totalPrice,
        public TaxConditions $taxConditions,
        public ?string $id = null,
        public ?string $organizationId = null,
        public ?string $createdDate = null,
        public ?string $updatedDate = null,
        public ?int $version = null,
        public ?string $language = null,
        public ?bool $archived = null,
        public ?VoucherStatus $voucherStatus = null,
        public ?ElectronicDocumentProfile $electronicDocumentProfile = null,
        #[ListOf(TaxAmount::class)] public ?array $taxAmounts = null,
        #[ListOf(RelatedVoucher::class)] public ?array $relatedVouchers = null,
        public ?string $printLayoutId = null,
        public ?string $title = null,
        public ?string $introduction = null,
        public ?string $remark = null,
        public ?ShippingConditions $shippingConditions = null,
    ) {}
}
