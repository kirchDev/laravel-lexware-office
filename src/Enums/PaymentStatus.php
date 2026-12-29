<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Enums;

enum PaymentStatus: string
{
    case Balanced = 'balanced';
    case OpenRevenue = 'openRevenue';
    case OpenExpense = 'openExpense';
}
