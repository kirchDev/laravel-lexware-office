<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class ContactRole extends Record
{
    protected const array READ_ONLY = ['number'];

    public function __construct(
        public ?int $number = null,
    ) {}
}
