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

## Request pacing

Workers sharing an API key share a pacing counter for each Unix second. Each counter has a two-second TTL. The client checks the original pacing deadline before every cache operation. If the counter expires or the second changes between initialization and increment, the client tries the current window within that deadline. Custom and failover stores must preserve expiry even when an increment reaches an expired key. [Pacing contract](https://github.com/kirchDev/laravel-lexware-office/blob/dev/CONVENTIONS.md#shared-fixed-window-pacing)

::page-cards{path="/guides"}
::

::page-cards{path="/contributing"}
::
