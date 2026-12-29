<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use KirchDev\LexwareOffice\Data\PostingCategory;

final readonly class PostingCategories extends Resource
{
    protected const string PATH = 'posting-categories';

    /** @return list<PostingCategory> */
    public function list(): array
    {
        return $this->http->list(self::PATH, PostingCategory::class);
    }
}
