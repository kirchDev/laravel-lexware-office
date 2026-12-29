<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use BackedEnum;
use JsonException;
use KirchDev\LexwareOffice\Support\Json;
use KirchDev\LexwareOffice\Support\ListOf;
use KirchDev\LexwareOffice\Support\QuotedNumber;
use ReflectionClass;
use ReflectionNamedType;
use stdClass;
use ValueError;

abstract readonly class Record
{
    /** @var list<string> */
    protected const array READ_ONLY = [];

    final public static function fromJson(string $json): static
    {
        return static::fromObject(Json::object($json));
    }

    final public static function fromObject(stdClass $object): static
    {
        $fields = [];
        $class = new ReflectionClass(static::class);
        foreach ($class->getConstructor()?->getParameters() ?? [] as $parameter) {
            $name = $parameter->getName();
            if (! property_exists($object, $name) || $object->$name === null) {
                if (! $parameter->isDefaultValueAvailable()) {
                    throw new JsonException("Missing required field {$name}.");
                }

                continue;
            }

            $value = $object->$name;
            $list = $parameter->getAttributes(ListOf::class)[0] ?? null;
            if ($list !== null) {
                if (! is_array($value) || ! array_is_list($value)) {
                    throw new JsonException("Expected a list in {$name}.");
                }
                $itemType = $list->newInstance()->type;
                $fields[$name] = array_map(fn ($item) => self::field($itemType, $item), $value);
            } else {
                /** @var ReflectionNamedType $type */
                $type = $parameter->getType();
                if (is_string($value) && $parameter->getAttributes(QuotedNumber::class) !== []) {
                    $value = new Decimal($value);
                }
                $fields[$name] = self::field($type->getName(), $value);
            }
        }

        return $class->newInstanceArgs($fields);
    }

    private static function field(string $type, mixed $value): mixed
    {
        if (is_subclass_of($type, self::class) && $value instanceof stdClass) {
            return $type::fromObject($value);
        }
        if (is_subclass_of($type, BackedEnum::class) && is_string($value)) {
            try {
                return $type::from($value);
            } catch (ValueError $e) {
                throw new JsonException("Unknown {$type} value.", previous: $e);
            }
        }
        if ($type === Decimal::class && is_int($value)) {
            return new Decimal((string) $value);
        }
        if (get_debug_type($value) !== $type) {
            throw new JsonException("Expected {$type}, received ".get_debug_type($value).'.');
        }

        return $value;
    }

    /** @return array<string, mixed> */
    final public function writeFields(): array
    {
        return array_diff_key(array_filter(get_object_vars($this), static fn ($value) => $value !== null), array_flip(static::READ_ONLY));
    }
}
