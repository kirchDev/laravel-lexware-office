<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Enums;

enum VoucherlistSort: string
{
    case VoucherDate = 'voucherDate';
    case VoucherNumber = 'voucherNumber';
    case CreatedDate = 'createdDate';
    case UpdatedDate = 'updatedDate';
}
