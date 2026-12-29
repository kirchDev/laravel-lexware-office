<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Support;

use BackedEnum;
use JsonException;
use KirchDev\LexwareOffice\Data\Decimal;
use KirchDev\LexwareOffice\Data\Record;
use stdClass;

final class Json
{
    public static function object(string $json): stdClass
    {
        $value = self::decode($json);

        return $value instanceof stdClass ? $value : throw new JsonException('Expected a JSON object.');
    }

    /** @return list<mixed> */
    public static function list(string $json): array
    {
        $value = self::decode($json);

        return is_array($value) && array_is_list($value) ? $value : throw new JsonException('Expected a JSON array.');
    }

    private static function decode(string $json): mixed
    {
        if (! json_validate($json)) {
            throw new JsonException('Invalid JSON.');
        }
        // A numeric index is distinguishable from every JSON string and survives
        // json_decode exactly. Indexing also handles duplicate object members.
        $tokens = [];
        $indexed = preg_replace_callback(
            '~"(?:[^"\\\\]++|\\\\.)*+"(*SKIP)(*F)|-?(?:0|[1-9][0-9]*)(?:\.[0-9]+)?(?:[eE][+-]?[0-9]+)?~',
            static function (array $match) use (&$tokens): string {
                $tokens[] = $match[0];

                return (string) array_key_last($tokens);
            }, $json
        );
        $value = json_decode($indexed ?? '', flags: JSON_THROW_ON_ERROR);
        self::restoreNumbers($value, $tokens);

        return $value;
    }

    /** @param list<string> $tokens */
    private static function restoreNumbers(mixed &$value, array &$tokens): void
    {
        if (is_int($value)) {
            $token = $tokens[$value];
            $integer = (int) $token;
            $value = (string) $integer === $token ? $integer : new Decimal($token);
        } elseif ($value instanceof stdClass) {
            foreach (array_keys(get_object_vars($value)) as $key) {
                self::restoreNumbers($value->$key, $tokens);
            }
        } elseif (is_array($value)) {
            foreach ($value as &$item) {
                self::restoreNumbers($item, $tokens);
            }
        }
    }

    public static function encode(mixed $value): string
    {
        if ($value instanceof Decimal) {
            return $value->value;
        }
        if ($value instanceof BackedEnum) {
            return self::encode($value->value);
        }
        if ($value instanceof Record) {
            $fields = [];
            foreach ($value->writeFields() as $key => $field) {
                $fields[] = self::encode($key).':'.self::encode($field);
            }

            return '{'.implode(',', $fields).'}';
        }
        if (is_array($value) && array_is_list($value)) {
            return '['.implode(',', array_map(self::encode(...), $value)).']';
        }
        if (! is_scalar($value) || is_float($value)) {
            throw new JsonException('Unsupported wire value. Use Decimal for a fractional number.');
        }

        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
