<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Support;

use DateTimeImmutable;
use DateTimeInterface;

final class RetryAfter
{
    private const int MAX_SECONDS = 2147483;

    public static function milliseconds(string $header, int $now): int
    {
        $header = trim($header, " \t");
        if (ctype_digit($header)) {
            return min((int) $header, self::MAX_SECONDS) * 1000;
        }
        if (! preg_match('/^[A-Za-z]{3}, [0-9]{2} [A-Za-z]{3} [0-9]{4} [0-9]{2}:[0-9]{2}:[0-9]{2} GMT$/D', $header)) {
            return 0;
        }
        $date = DateTimeImmutable::createFromFormat(DateTimeInterface::RFC7231, $header, new \DateTimeZone('GMT'));
        if (! $date || $date->format(DateTimeInterface::RFC7231) !== $header) {
            return 0;
        }

        return max(0, min(self::MAX_SECONDS, $date->getTimestamp() - $now)) * 1000;
    }
}
