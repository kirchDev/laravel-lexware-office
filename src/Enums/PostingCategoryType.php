<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Enums;

enum PostingCategoryType: string
{
    case Income = 'income';
    case Outgo = 'outgo';
}
