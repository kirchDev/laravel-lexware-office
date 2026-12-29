---
name: lexware-office-development
description: 'Work with kirchdev/laravel-lexware-office in Laravel to read invoices and profiles, preserve exact amounts, handle retries and rate limits, and consume verified webhooks.'
---

# Lexware Office development

Use this skill when integrating Lexware Office (formerly lexoffice) into a Laravel
application. Set `LEXWARE_OFFICE_API_KEY` in the application environment. The
package registers the `KirchDev\LexwareOffice\Client` singleton automatically.
Inject it or use the `LexwareOffice` facade.

## Read an invoice

Pass the invoice UUID as `$invoiceId`. The voucher number is for display.
The resource returns a typed `Invoice`. Keep the amount and its currency together.

```php
use KirchDev\LexwareOffice\Facades\LexwareOffice;

$invoice = LexwareOffice::invoices()->get($invoiceId);

return [
    'number' => $invoice->voucherNumber,
    'gross' => $invoice->totalPrice->totalGrossAmount?->value,
    'currency' => $invoice->totalPrice->currency,
];
```

The `value` property of a `Decimal` holds the original number as a string,
including trailing zeros. Keep a missing total as `null`. Casting to a float
loses precision.

## Build an exact unit price

Construct amounts, quantities and tax rates from decimal strings. The client
encodes these as JSON numbers. Creating a data object alone sends no request.

```php
use KirchDev\LexwareOffice\Data\Decimal;
use KirchDev\LexwareOffice\Data\UnitPrice;

return new UnitPrice(
    currency: 'EUR',
    netAmount: new Decimal('19.9900'),
    taxRatePercentage: new Decimal('19'),
);
```

## Handle rate limits

The client retries HTTP 429 responses and GET requests that return 5xx. It waits
for the longer of exponential backoff and `Retry-After`. The default budget is
three retries after the first request (`LEXWARE_OFFICE_MAX_RETRIES`).

For an optional company label, omit it if the final response is 429 or the
local pacing wait times out. Let other failures, such as a bad API key, surface.

```php
use KirchDev\LexwareOffice\Exceptions\RateLimited;
use KirchDev\LexwareOffice\Facades\LexwareOffice;

try {
    return LexwareOffice::profile()->get()->companyName;
} catch (RateLimited) {
    return null;
}
```

Workers using the same API key need a common clock, rate and shared cache
namespace with atomic add and increment. Set `LEXWARE_OFFICE_CACHE_STORE`
accordingly. Avoid retry loops around writes. A 5xx can follow a successful
creation, so leave `LEXWARE_OFFICE_RETRY_WRITES` off to avoid duplicates.
The client does not replay connection failures.

## Receive verified webhooks

Set `LEXWARE_OFFICE_WEBHOOK_ENABLED=true` and set
`LEXWARE_OFFICE_WEBHOOK_ORGANIZATION_ID` to the expected organization ID.
Refresh the configuration and route caches. Subscribe to `contact.created` at
the public HTTPS URL of the `lexware-office.webhook` route (default path
`/webhooks/lexware-office`). The package answers the HEAD probe and verifies
the `X-Lxo-Signature` header against the original POST body.

Register this listener in a service provider's `boot()` method, with the imports
at file scope. Use the same organization-specific key when caching the list.

```php
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use KirchDev\LexwareOffice\Events\ContactCreated;

Event::listen(ContactCreated::class, function (ContactCreated $event): void {
    Cache::forget("lexware:{$event->payload->organizationId}:contacts");
});
```

The signing key covers multiple organizations. If your application accepts
more than one, match each verified organization ID to a known tenant before
processing its events. Deliveries can repeat. Make listeners idempotent and
queue slow work.

## Test offline

- Use a dummy key with Laravel HTTP fakes and prevent stray requests. Supply
  invoice fixtures as raw JSON so the test preserves decimal precision. Fake
  sleep and return a 429 with `Retry-After` followed by a successful profile.
- Post the signed fixture as raw bytes. A valid delivery returns 204 and
  invalidates the contact list. Change the event date without signing again
  and expect 401. A valid signature for a different configured organization
  returns 403. Neither rejection dispatches an event or changes the cache.
