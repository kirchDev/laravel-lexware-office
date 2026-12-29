<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Enums\PostingCategoryType;

final readonly class PostingCategory extends Record
{
    public function __construct(
        public string $id,
        public string $name,
        public PostingCategoryType $type,
        public bool $contactRequired,
        public bool $splitAllowed,
        public string $groupName,
    ) {}
}
