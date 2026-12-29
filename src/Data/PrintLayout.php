<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class PrintLayout extends Record
{
    public function __construct(
        public string $id,
        public string $name,
        public bool $default,
    ) {}
}
