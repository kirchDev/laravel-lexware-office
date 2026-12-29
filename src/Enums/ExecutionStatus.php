<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Enums;

enum ExecutionStatus: string
{
    case Active = 'ACTIVE';
    case Paused = 'PAUSED';
    case Ended = 'ENDED';
}
