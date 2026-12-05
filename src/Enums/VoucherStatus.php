<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Enums;

enum VoucherStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case Paid = 'paid';
    case PaidOff = 'paidoff';
    case Voided = 'voided';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
}
