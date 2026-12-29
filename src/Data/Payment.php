<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Enums\PaymentStatus;
use KirchDev\LexwareOffice\Enums\VoucherStatus;
use KirchDev\LexwareOffice\Enums\VoucherType;
use KirchDev\LexwareOffice\Support\ListOf;
use KirchDev\LexwareOffice\Support\QuotedNumber;

final readonly class Payment extends Record
{
    /**
     * @param  list<PaymentItem>|null  $paymentItems
     */
    public function __construct(
        #[QuotedNumber] public Decimal $openAmount,
        public string $currency,
        public PaymentStatus $paymentStatus,
        public VoucherType $voucherType,
        public VoucherStatus $voucherStatus,
        public ?string $paidDate = null,
        #[ListOf(PaymentItem::class)] public ?array $paymentItems = null,
    ) {}
}
