<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Enums\TaxType;
use KirchDev\LexwareOffice\Enums\VoucherStatus;
use KirchDev\LexwareOffice\Enums\VoucherType;
use KirchDev\LexwareOffice\Support\ListOf;

final readonly class Voucher extends Record
{
    protected const array READ_ONLY = ['id', 'organizationId', 'createdDate', 'updatedDate'];

    /**
     * @param  list<VoucherItem>|null  $voucherItems
     * @param  list<string>|null  $files
     */
    public function __construct(
        public VoucherType $type,
        public TaxType $taxType,
        public ?int $version = null,
        public ?string $id = null,
        public ?string $organizationId = null,
        public ?VoucherStatus $voucherStatus = null,
        public ?string $voucherNumber = null,
        public ?string $voucherDate = null,
        public ?string $shippingDate = null,
        public ?string $dueDate = null,
        public ?Decimal $totalGrossAmount = null,
        public ?Decimal $totalTaxAmount = null,
        public ?bool $useCollectiveContact = null,
        public ?string $contactName = null,
        public ?string $contactId = null,
        public ?string $remark = null,
        #[ListOf(VoucherItem::class)] public ?array $voucherItems = null,
        #[ListOf('string')] public ?array $files = null,
        public ?string $createdDate = null,
        public ?string $updatedDate = null,
    ) {}
}
