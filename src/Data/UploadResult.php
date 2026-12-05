<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class UploadResult extends Record
{
    public function __construct(
        public string $id,
        public string $voucherId,
    ) {}
}
