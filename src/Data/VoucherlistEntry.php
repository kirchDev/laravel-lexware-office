<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

/** The type and status stay strings because Lexware announces new values for this endpoint. */
final readonly class VoucherlistEntry extends Record
{
    public function __construct(
        public string $id,
        public string $voucherType,
        public string $voucherStatus,
        public ?string $voucherNumber = null,
        public ?string $voucherDate = null,
        public ?string $createdDate = null,
        public ?string $updatedDate = null,
        public ?string $dueDate = null,
        public ?string $contactId = null,
        public ?string $contactName = null,
        public ?Decimal $totalAmount = null,
        public ?Decimal $openAmount = null,
        public ?string $currency = null,
        public ?bool $archived = null,
    ) {}
}
