<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use InvalidArgumentException;
use Stringable;

final readonly class Decimal implements Stringable
{
    public function __construct(public string $value)
    {
        if (! preg_match('/^-?(?:0|[1-9][0-9]*)(?:\.[0-9]+)?(?:[eE][+-]?[0-9]+)?$/D', $value)) {
            throw new InvalidArgumentException('Expected an exact JSON number.');
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
