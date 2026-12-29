<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class VoucherFile extends Record
{
    public function __construct(
        public string $id,
    ) {}
}
