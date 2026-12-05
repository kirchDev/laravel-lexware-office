<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Enums\ArticleType;

final readonly class Article extends Record
{
    protected const array READ_ONLY = ['id', 'organizationId', 'createdDate', 'updatedDate', 'archived'];

    public function __construct(
        public string $title,
        public ArticleType $type,
        public string $unitName,
        public ArticlePrice $price,
        public ?int $version = null,
        public ?string $id = null,
        public ?string $organizationId = null,
        public ?string $createdDate = null,
        public ?string $updatedDate = null,
        public ?bool $archived = null,
        public ?string $description = null,
        public ?string $articleNumber = null,
        public ?string $gtin = null,
        public ?string $note = null,
    ) {}
}
