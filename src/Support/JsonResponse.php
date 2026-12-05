<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Support;

use InvalidArgumentException;
use JsonException;
use KirchDev\LexwareOffice\Data\Record;
use KirchDev\LexwareOffice\Exceptions\LexwareOfficeException;
use stdClass;

final readonly class JsonResponse
{
    public function __construct(public int $status, public stdClass $body) {}

    /** @template T of Record
     * @param  class-string<T>  $class
     * @return T
     */
    public function record(string $class): Record
    {
        return $this->item($class, $this->body);
    }

    /** @template T of Record
     * @param  class-string<T>  $class
     * @return T
     */
    public function item(string $class, mixed $object): Record
    {
        if (! $object instanceof stdClass) {
            throw new LexwareOfficeException("Expected an object for {$class}.", $this->status);
        }
        try {
            return $class::fromObject($object);
        } catch (JsonException|InvalidArgumentException $e) {
            throw new LexwareOfficeException("Invalid {$class} in response.", $this->status, previous: $e);
        }
    }
}
