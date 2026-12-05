<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Exceptions;

use stdClass;

final class Validation extends LexwareOfficeException
{
    /** @return list<stdClass> */
    public function issues(): array
    {
        $issues = $this->error->details ?? $this->error->IssueList ?? [];

        return is_array($issues) ? array_values(array_filter($issues, static fn ($issue) => $issue instanceof stdClass)) : [];
    }
}
