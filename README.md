<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/_assets/brand/wordmark-dark.svg">
  <img alt="laravel-lexware-office" src="docs/_assets/brand/wordmark.svg" height="40">
</picture>

**Lexware Office (formerly lexoffice) API client for Laravel: typed resources, rate limiting, retries, and verified webhooks.**

[![Latest Version on Packagist](https://img.shields.io/packagist/v/kirchdev/laravel-lexware-office.svg?style=flat-square&color=4f46e5)](https://packagist.org/packages/kirchdev/laravel-lexware-office)
[![Total Downloads](https://img.shields.io/packagist/dt/kirchdev/laravel-lexware-office.svg?style=flat-square&color=4f46e5)](https://packagist.org/packages/kirchdev/laravel-lexware-office)
[![Tests](https://img.shields.io/github/actions/workflow/status/kirchDev/laravel-lexware-office/ci.yml?branch=main&style=flat-square&label=tests)](https://github.com/kirchDev/laravel-lexware-office/actions/workflows/ci.yml)
[![PHP Version](https://img.shields.io/packagist/dependency-v/kirchdev/laravel-lexware-office/php?style=flat-square&color=8993be)](https://packagist.org/packages/kirchdev/laravel-lexware-office)
[![Laravel Version](https://img.shields.io/packagist/dependency-v/kirchdev/laravel-lexware-office/illuminate%2Fsupport?style=flat-square&label=laravel&color=ff2d20)](https://packagist.org/packages/kirchdev/laravel-lexware-office)
[![License](https://img.shields.io/packagist/l/kirchdev/laravel-lexware-office.svg?style=flat-square&color=10b981)](LICENSE)

</div>

---

```php
use KirchDev\LexwareOffice\Facades\LexwareOffice;

$invoice = LexwareOffice::invoices()->get($invoiceId);
```

Read the exact invoice total with `$invoice->totalPrice->totalGrossAmount?->value`.

## 📦 Installation

Requires PHP 8.4+ with OpenSSL and Laravel 13.

```bash
composer require kirchdev/laravel-lexware-office
```

Set `LEXWARE_OFFICE_API_KEY` to the API key for your organization. The package registers its service provider automatically. [Create a Lexware API key](https://app.lexware.de/addons/public-api)

## 🚀 Quick start

Create a customer, then retrieve the contact by the ID in the action result.

```php
use KirchDev\LexwareOffice\Data\{Contact, ContactRole, ContactRoles, Person};
use KirchDev\LexwareOffice\Facades\LexwareOffice;

$contacts = LexwareOffice::contacts();
$result = $contacts->create(new Contact(
    roles: new ContactRoles(customer: new ContactRole()),
    version: 0,
    person: new Person(lastName: 'Musterfrau', firstName: 'Inge'),
));

$customer = $contacts->get($result->id);
foreach ($contacts->list(name: 'Musterfrau', customer: true) as $match) {
    echo $match->id, PHP_EOL;
}
```

## ✨ Features

- **🧾 Sales documents** — Create draft or finalized invoices, quotations, order confirmations, delivery notes and credit notes, and dunnings for an invoice. Read down payment invoices and recurring templates. Download the PDF or supported e-invoice representation.
- **📚 Bookkeeping** — Create and update vouchers, attach receipts, search the voucherlist and read payments. [Bookkeeping guide](docs/1.guides/3.bookkeeping.md)
- **🗂️ Reference data** — Read the profile, countries, posting categories, payment conditions and print layouts.
- **📎 Files** — Upload voucher bytes as multipart data. Read the file ID and voucher ID from the accepted upload.
- **🔢 Exact decimals** — Use `new Decimal('19.9900')` for amounts, tax rates and quantities. The client writes JSON numbers and preserves their precision when reading.
- **⏱️ Shared rate limiting** — Workers sharing a cache coordinate requests per API key. The client handles throttling and temporary server failures. [Retry and configuration contract](CONVENTIONS.md#transport-and-errors)
- **📡 Webhooks** — Register subscriptions and listen for signed events such as `InvoiceStatusChanged`. [Webhook setup](docs/1.guides/1.receive-webhooks.md)

## ⚙️ Configuration

The default gateway is `https://api.lexware.io`. Set `LEXWARE_OFFICE_CACHE_STORE` to a shared cache that supports atomic add and increment for all workers using the same API key. To publish the configuration, run `php artisan vendor:publish --tag=lexware-office-config`. [Configuration](config/lexware-office.php)

## 🧭 Laravel Boost

The package ships a short [guideline](resources/boost/guidelines/core.blade.php) and the [lexware-office-development skill](resources/boost/skills/lexware-office-development/SKILL.md) for invoice reads, exact amounts, retries and verified webhooks. You can also read the skill directly.

1. If your application doesn't have [Laravel Boost](https://laravel.com/docs/13.x/boost) yet, run `composer require laravel/boost --dev`.
2. Run `php artisan boost:install` in the application, even if you previously installed Boost. Enable **guidelines** and **skills**, select **kirchdev/laravel-lexware-office** in the third-party package list and choose your agent.
3. Check discovery with `php artisan boost:list-skills`. Look for `lexware-office-development` in your agent's skills directory to confirm installation.

Run `php artisan boost:update` to refresh the selected resources after upgrades.

## 🤝 Contributing

Target `dev` and run the full gate locally. HTTP tests run against shared fixtures and the official signed webhook example. [Development setup](CONTRIBUTING.md)

## 🎨 Assets & Branding

The [wordmark](docs/_assets/brand/wordmark.svg) pairs an [AI-generated image mark](docs/_assets/brand/mark.svg) (placeholder artwork) with lettering set in Geist Bold. [Branding details](docs/2.contributing/3.branding.md)

## 🛣️ Versioning

Releases follow [Semantic Versioning](https://semver.org/) through [bumpthis](https://github.com/kirchDev/bumpthis). The first release creates the changelog.

## 📄 License

[MIT](LICENSE) © [Titus Kirch](https://github.com/TitusKirch/) / [IT-Dienstleistungen Titus Kirch](https://kirch.dev)
