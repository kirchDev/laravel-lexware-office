<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use KirchDev\LexwareOffice\Data\PrintLayout;

final readonly class PrintLayouts extends Resource
{
    protected const string PATH = 'print-layouts';

    /** @return list<PrintLayout> */
    public function list(): array
    {
        return $this->http->list(self::PATH, PrintLayout::class);
    }
}
