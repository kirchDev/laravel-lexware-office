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
    case Transferred = 'transferred';
    case SepaDebit = 'sepadebit';
    case Overdue = 'overdue';
    case Unchecked = 'unchecked';
    case Blank = 'blank';
}
