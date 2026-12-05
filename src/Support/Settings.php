<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Support;

use InvalidArgumentException;

final class Settings
{
    public static function optional(#[\SensitiveParameter] mixed $value): ?string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }
        if (! is_string($value)) {
            throw new InvalidArgumentException('Expected a string configuration value.');
        }

        return $value;
    }

    public static function flag(string $key, mixed $value): bool
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return false;
        }
        if (is_bool($value)) {
            return $value;
        }
        if (is_string($value) || is_int($value)) {
            $flag = filter_var(trim((string) $value), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($flag !== null) {
                return $flag;
            }
        }
        throw new InvalidArgumentException("Expected a boolean for {$key}.");
    }

    public static function integer(string $key, mixed $value, int $default, int $minimum = 0): int
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return $default;
        }
        if (is_int($value) || is_string($value)) {
            $digits = trim((string) $value);
            if (ctype_digit($digits)) {
                $canonical = ltrim($digits, '0') ?: '0';
                $number = (int) $canonical;
                if ((string) $number === $canonical && $number >= $minimum && $number <= 2147483647) {
                    return $number;
                }
            }
        }
        throw new InvalidArgumentException("Expected an integer of at least {$minimum} for {$key}.");
    }

    public static function gateway(mixed $value): string
    {
        $url = self::optional($value) ?? 'https://api.lexware.io';
        $parts = parse_url($url);
        if (! is_array($parts) || ! in_array($parts['scheme'] ?? '', ['https', 'http'], true)
            || empty($parts['host']) || isset($parts['query']) || isset($parts['fragment'])
            || isset($parts['user']) || isset($parts['pass']) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('Expected an absolute HTTP gateway URL without credentials, query or fragment.');
        }

        return $url;
    }

    public static function baseUrl(mixed $value): string
    {
        $gateway = self::gateway($value);
        $path = rtrim((string) parse_url($gateway, PHP_URL_PATH), '/');
        $url = rtrim($gateway, '/');
        if (str_ends_with($path, '/v1')) {
            $url = substr($url, 0, -3);
        }

        return $url.'/v1/';
    }
}
