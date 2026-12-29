<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Enums\ElectronicDocumentProfile;
use KirchDev\LexwareOffice\Enums\VoucherStatus;
use KirchDev\LexwareOffice\Support\ListOf;

final readonly class DownPaymentInvoice extends Record
{
    /**
     * @param  list<LineItem>  $lineItems
     * @param  list<TaxAmount>|null  $taxAmounts
     * @param  list<RelatedVoucher>|null  $relatedVouchers
     */
    public function __construct(
        public string $id,
        public string $organizationId,
        public string $createdDate,
        public string $updatedDate,
        public int $version,
        public VoucherStatus $voucherStatus,
        public string $voucherDate,
        public Address $address,
        #[ListOf(LineItem::class)] public array $lineItems,
        public TotalPrice $totalPrice,
        public TaxConditions $taxConditions,
        public ?string $language = null,
        public ?bool $archived = null,
        public ?string $voucherNumber = null,
        public ?string $dueDate = null,
        public ?ElectronicDocumentProfile $electronicDocumentProfile = null,
        #[ListOf(TaxAmount::class)] public ?array $taxAmounts = null,
        public ?PaymentConditions $paymentConditions = null,
        public ?ShippingConditions $shippingConditions = null,
        public ?string $closingInvoiceId = null,
        #[ListOf(RelatedVoucher::class)] public ?array $relatedVouchers = null,
        public ?string $printLayoutId = null,
        public ?string $title = null,
        public ?string $introduction = null,
        public ?string $remark = null,
    ) {}
}
