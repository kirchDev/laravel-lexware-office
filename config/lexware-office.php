<?php

declare(strict_types=1);

use Illuminate\Support\Env;
use KirchDev\LexwareOffice\Support\Settings;

return [
    'api_key' => Settings::optional(Env::getRepository()->get('LEXWARE_OFFICE_API_KEY')),
    'base_url' => Settings::gateway(Env::getRepository()->get('LEXWARE_OFFICE_BASE_URL')),
    'timeout' => Settings::integer('timeout', Env::getRepository()->get('LEXWARE_OFFICE_TIMEOUT'), 30, 1),
    'cache_store' => Settings::optional(Env::getRepository()->get('LEXWARE_OFFICE_CACHE_STORE')),
    'requests_per_second' => Settings::integer('requests_per_second', Env::getRepository()->get('LEXWARE_OFFICE_REQUESTS_PER_SECOND'), 2),
    'max_retries' => Settings::integer('max_retries', Env::getRepository()->get('LEXWARE_OFFICE_MAX_RETRIES'), 3),
    'retry_delay_ms' => Settings::integer('retry_delay_ms', Env::getRepository()->get('LEXWARE_OFFICE_RETRY_DELAY_MS'), 500),
    'retry_writes' => Settings::flag('retry_writes', Env::getRepository()->get('LEXWARE_OFFICE_RETRY_WRITES')),
    'webhook_enabled' => Settings::flag('webhook_enabled', Env::getRepository()->get('LEXWARE_OFFICE_WEBHOOK_ENABLED')),
    'webhook_path' => Settings::optional(Env::getRepository()->get('LEXWARE_OFFICE_WEBHOOK_PATH')) ?? 'webhooks/lexware-office',
    'webhook_public_key_path' => Settings::optional(Env::getRepository()->get('LEXWARE_OFFICE_WEBHOOK_PUBLIC_KEY_PATH')),
    'webhook_organization_id' => Settings::optional(Env::getRepository()->get('LEXWARE_OFFICE_WEBHOOK_ORGANIZATION_ID')),
];
