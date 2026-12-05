<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class ActionResult extends Record
{
    public function __construct(
        public string $id,
        public string $resourceUri,
        public string $createdDate,
        public string $updatedDate,
        public int $version,
    ) {}
}
