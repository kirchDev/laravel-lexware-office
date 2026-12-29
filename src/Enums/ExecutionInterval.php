<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Enums;

enum ExecutionInterval: string
{
    case Weekly = 'WEEKLY';
    case Biweekly = 'BIWEEKLY';
    case Monthly = 'MONTHLY';
    case Quarterly = 'QUARTERLY';
    case Biannually = 'BIANNUALLY';
    case Annually = 'ANNUALLY';
}
