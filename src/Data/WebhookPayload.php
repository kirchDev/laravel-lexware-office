<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class WebhookPayload extends Record
{
    public function __construct(
        public string $organizationId,
        public string $eventType,
        public string $resourceId,
        public string $eventDate,
    ) {}
}
