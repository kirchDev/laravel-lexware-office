<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Enums;

enum RecurringTemplateSort: string
{
    case CreatedDate = 'createdDate';
    case UpdatedDate = 'updatedDate';
    case LastExecutionDate = 'lastExecutionDate';
    case NextExecutionDate = 'nextExecutionDate';
}
