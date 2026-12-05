<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use KirchDev\LexwareOffice\Support\Settings;
use KirchDev\LexwareOffice\Webhooks\WebhookController;

if (Settings::flag('webhook_enabled', config('lexware-office.webhook_enabled'))) {
    $path = config('lexware-office.webhook_path');
    Route::match(['HEAD'], $path, [WebhookController::class, 'probe']);
    Route::post($path, WebhookController::class)->name('lexware-office.webhook');
}
