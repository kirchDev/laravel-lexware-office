<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Events;

use KirchDev\LexwareOffice\Data\WebhookPayload;

readonly class WebhookReceived
{
    public function __construct(public WebhookPayload $payload) {}
}
