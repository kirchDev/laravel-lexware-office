<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Exceptions;

use RuntimeException;
use stdClass;
use Throwable;

class LexwareOfficeException extends RuntimeException
{
    public function __construct(string $message, public readonly ?int $status = null,
        public readonly stdClass $error = new stdClass, ?Throwable $previous = null)
    {
        parent::__construct($message, $status ?? 0, $previous);
    }
}
