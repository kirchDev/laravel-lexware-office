<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Enums\EventType;

final readonly class EventSubscription extends Record
{
    public function __construct(
        public string $subscriptionId,
        public string $organizationId,
        public string $createdDate,
        public EventType $eventType,
        public string $callbackUrl,
    ) {}
}
