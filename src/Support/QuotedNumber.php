<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Support;

use Attribute;

/** Marks a decimal that Lexware documents as a number but also returns as a quoted string. */
#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class QuotedNumber {}
