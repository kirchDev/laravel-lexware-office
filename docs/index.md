---
title: Documentation
description: Guides for integrating the Lexware Office API with Laravel.
navigation: false
---

## Get started

In a Laravel 13 application with PHP 8.4 or newer and OpenSSL, run:

```bash
composer require kirchdev/laravel-lexware-office
```

Set `LEXWARE_OFFICE_API_KEY` in the application's environment. The package registers its service provider automatically. [Create a Lexware API key](https://app.lexware.de/addons/public-api)

Use the invoice ID to fetch an invoice and read its exact gross total.

```php
use KirchDev\LexwareOffice\Facades\LexwareOffice;

$invoice = LexwareOffice::invoices()->get($invoiceId);
$total = $invoice->totalPrice->totalGrossAmount?->value;
```

## Laravel Boost

In the application that directly requires `kirchdev/laravel-lexware-office`, add [Laravel Boost](https://laravel.com/docs/13.x/boost) with `composer require laravel/boost --dev` if it isn't installed yet.

Run `php artisan boost:install` interactively, including in applications that already use Boost.

1. Enable both **guidelines** and **skills**.
2. Select **kirchdev/laravel-lexware-office** in the third-party package list.
3. Choose an agent that supports skills.

`php artisan boost:list-skills` lists available skills. To confirm installation, look for the Lexware Office guideline in your agent's instructions and `lexware-office-development/SKILL.md` in its skills directory. Run `php artisan boost:update` after upgrading the package to refresh your selection.

The [skill](https://github.com/kirchDev/laravel-lexware-office/blob/dev/resources/boost/skills/lexware-office-development/SKILL.md) also works as a standalone guide to invoice totals, retries and verified webhook listeners.

## Request pacing

Workers sharing an API key share a pacing counter for each Unix second. Each counter has a two-second TTL. The client checks the original pacing deadline before every cache operation. If the counter expires or the second changes between initialization and increment, the client tries the current window within that deadline. Custom and failover stores must preserve expiry even when an increment reaches an expired key. [Pacing contract](https://github.com/kirchDev/laravel-lexware-office/blob/dev/CONVENTIONS.md#shared-fixed-window-pacing)

::page-cards{path="/guides"}
::

::page-cards{path="/contributing"}
::
