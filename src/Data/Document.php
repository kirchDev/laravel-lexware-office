<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class Document extends Record
{
    public function __construct(
        public string $documentFileId,
    ) {}
}
