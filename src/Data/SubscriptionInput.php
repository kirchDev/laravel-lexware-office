<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use InvalidArgumentException;
use KirchDev\LexwareOffice\Enums\EventType;

final readonly class SubscriptionInput extends Record
{
    public function __construct(
        public EventType $eventType,
        public string $callbackUrl,
    ) {
        if (filter_var($callbackUrl, FILTER_VALIDATE_URL) === false || strtolower((string) parse_url($callbackUrl, PHP_URL_SCHEME)) !== 'https'
            || parse_url($callbackUrl, PHP_URL_PORT) === 0 || preg_match('~^https://[^/?#]*:(?=[/?#]|$)~i', $callbackUrl)) {
            throw new InvalidArgumentException('A subscription callback requires an absolute HTTPS URL.');
        }
    }
}
