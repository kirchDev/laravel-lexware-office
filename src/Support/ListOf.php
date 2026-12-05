<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Support;

use Attribute;

#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class ListOf
{
    public function __construct(public string $type) {}
}
