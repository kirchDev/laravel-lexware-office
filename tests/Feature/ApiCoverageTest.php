<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use KirchDev\LexwareOffice\Data\Country;
use KirchDev\LexwareOffice\Data\Decimal;
use KirchDev\LexwareOffice\Data\DeliveryNote;
use KirchDev\LexwareOffice\Data\DownPaymentInvoice;
use KirchDev\LexwareOffice\Data\Dunning;
use KirchDev\LexwareOffice\Data\OrderConfirmation;
use KirchDev\LexwareOffice\Data\Payment;
use KirchDev\LexwareOffice\Data\PaymentCondition;
use KirchDev\LexwareOffice\Data\PaymentItem;
use KirchDev\LexwareOffice\Data\PostingCategory;
use KirchDev\LexwareOffice\Data\PrintLayout;
use KirchDev\LexwareOffice\Data\RecurringTemplate;
use KirchDev\LexwareOffice\Data\Voucher;
use KirchDev\LexwareOffice\Data\VoucherItem;
use KirchDev\LexwareOffice\Enums\CountryTaxClassification;
use KirchDev\LexwareOffice\Enums\ExecutionInterval;
use KirchDev\LexwareOffice\Enums\ExecutionStatus;
use KirchDev\LexwareOffice\Enums\MediaType;
use KirchDev\LexwareOffice\Enums\PaymentItemType;
use KirchDev\LexwareOffice\Enums\PaymentStatus;
use KirchDev\LexwareOffice\Enums\PostingCategoryType;
use KirchDev\LexwareOffice\Enums\RecurringTemplateSort;
use KirchDev\LexwareOffice\Enums\SortDirection;
use KirchDev\LexwareOffice\Enums\TaxType;
use KirchDev\LexwareOffice\Enums\VoucherlistSort;
use KirchDev\LexwareOffice\Enums\VoucherStatus;
use KirchDev\LexwareOffice\Enums\VoucherType;
use KirchDev\LexwareOffice\Exceptions\LexwareOfficeException;
use KirchDev\LexwareOffice\Facades\LexwareOffice;

function sentQuery(): array
{
    /** @var Request $request */
    $request = Http::recorded()->last()[0];
    parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

    return $query;
}

it('reads the additional vouchers and templates by id', function ($accessor, $path, $class) {
    Http::fakeSequence()->push(fixtureBody($path.'-get'));
    $record = LexwareOffice::{$accessor}()->get(EXAMPLE_ID);
    expectCall('GET', $path.'/'.EXAMPLE_ID);
    expect($record)->toBeInstanceOf($class)->and($record->id)->toBe(fixtureData($path.'-get')['id']);
})->with([
    ['orderConfirmations', 'order-confirmations', OrderConfirmation::class],
    ['deliveryNotes', 'delivery-notes', DeliveryNote::class],
    ['downPaymentInvoices', 'down-payment-invoices', DownPaymentInvoice::class],
    ['dunnings', 'dunnings', Dunning::class],
    ['recurringTemplates', 'recurring-templates', RecurringTemplate::class],
    ['vouchers', 'vouchers', Voucher::class],
]);

it('creates the additional vouchers from the documented body', function ($accessor, $path, $class, $arguments, $query) {
    $fixture = $path.'-create-request';
    Http::fakeSequence()->push(fixtureBody($path.'-create-response'), 201);
    $result = LexwareOffice::{$accessor}()->create($class::fromJson(fixtureBody($fixture)), ...$arguments);
    $request = expectCall('POST', $path.($query === [] ? '' : '?'.http_build_query($query)));
    $expected = json_decode(fixtureBody($fixture));
    unset($expected->archived);
    if ($path === 'dunnings') {
        unset($expected->totalPrice->totalNetAmount, $expected->totalPrice->totalGrossAmount, $expected->totalPrice->totalTaxAmount);
    }
    foreach ($path === 'delivery-notes' ? $expected->lineItems : [] as $item) {
        unset($item->unitPrice);
    }
    expect(json_decode($request->body()))->toEqual($expected)
        ->and($result->id)->toBe(fixtureData($path.'-create-response')['id']);
})->with([
    ['orderConfirmations', 'order-confirmations', OrderConfirmation::class, [true, EXAMPLE_ID], ['finalize' => 'true', 'precedingSalesVoucherId' => EXAMPLE_ID]],
    ['deliveryNotes', 'delivery-notes', DeliveryNote::class, [true, EXAMPLE_ID], ['finalize' => 'true', 'precedingSalesVoucherId' => EXAMPLE_ID]],
    ['deliveryNotes', 'delivery-notes', DeliveryNote::class, [], []],
    ['dunnings', 'dunnings', Dunning::class, [EXAMPLE_ID], ['precedingSalesVoucherId' => EXAMPLE_ID]],
    ['vouchers', 'vouchers', Voucher::class, [], []],
]);

it('downloads the additional sales vouchers from their file endpoint', function ($accessor, $path) {
    Http::fakeSequence()->push('pdf', 200, ['Content-Type' => 'application/pdf']);
    $file = LexwareOffice::{$accessor}()->download(EXAMPLE_ID, MediaType::Pdf);
    expect(expectCall('GET', $path.'/'.EXAMPLE_ID.'/file')->hasHeader('Accept', 'application/pdf'))->toBeTrue()
        ->and($file->contents)->toBe('pdf');
})->with([['orderConfirmations', 'order-confirmations'], ['deliveryNotes', 'delivery-notes'],
    ['downPaymentInvoices', 'down-payment-invoices'], ['dunnings', 'dunnings']]);

it('requires a preceding invoice for a dunning', function ($id) {
    expect(fn () => LexwareOffice::dunnings()->create(Dunning::fromJson(fixtureBody('dunnings-create-request')), $id))->toThrow(InvalidArgumentException::class);
    Http::assertNothingSent();
})->with(['', 'invalid']);

it('rejects line-item fields that the additional vouchers do not support', function ($accessor, $path, $class, $field, $value, $arguments) {
    $payload = fixtureData($path.'-create-request');
    $payload['lineItems'][0][$field] = $value;
    expect(fn () => LexwareOffice::{$accessor}()->create($class::fromJson(json_encode($payload)), ...$arguments))->toThrow(InvalidArgumentException::class);
    Http::assertNothingSent();
})->with([
    ['deliveryNotes', 'delivery-notes', DeliveryNote::class, 'discountPercentage', 0, []],
    ['deliveryNotes', 'delivery-notes', DeliveryNote::class, 'optional', false, []],
    ['orderConfirmations', 'order-confirmations', OrderConfirmation::class, 'subItems', [], []],
    ['dunnings', 'dunnings', Dunning::class, 'alternative', false, [EXAMPLE_ID]],
]);

it('reads the unpaged reference lists', function ($accessor, $path, $class) {
    Http::fakeSequence()->push(fixtureBody($path.'-list'));
    $list = LexwareOffice::{$accessor}()->list();
    expectCall('GET', $path);
    expect($list)->toHaveCount(count(fixtureData($path.'-list')))->each->toBeInstanceOf($class);
})->with([['countries', 'countries', Country::class], ['paymentConditions', 'payment-conditions', PaymentCondition::class],
    ['postingCategories', 'posting-categories', PostingCategory::class], ['printLayouts', 'print-layouts', PrintLayout::class]]);

it('maps the typed fields of the reference lists', function () {
    Http::fakeSequence()->push(fixtureBody('countries-list'))->push(fixtureBody('posting-categories-list'))
        ->push(fixtureBody('payment-conditions-list'))->push(fixtureBody('print-layouts-list'));
    expect(array_column(LexwareOffice::countries()->list(), 'taxClassification'))->toBe(CountryTaxClassification::cases())
        ->and(LexwareOffice::postingCategories()->list()[0]->type)->toBe(PostingCategoryType::Outgo)
        ->and(LexwareOffice::paymentConditions()->list()[1]->paymentDiscountConditions->discountPercentage->value)->toBe('3.00')
        ->and(LexwareOffice::printLayouts()->list()[0]->default)->toBeTrue();
});

it('retains the status when a reference list is malformed', function ($body) {
    Http::fakeSequence()->push($body, 203);
    expect(fn () => LexwareOffice::countries()->list())->toThrow(fn (LexwareOfficeException $e) => expect($e->status)->toBe(203));
})->with(['{}', 'text', '[1]', '[{}]']);

it('reads the profile', function () {
    Http::fakeSequence()->push(fixtureBody('profile-get'));
    $profile = LexwareOffice::profile()->get();
    expectCall('GET', 'profile');
    expect($profile->created->userEmail)->toBe(fixtureData('profile-get')['created']['userEmail'])
        ->and($profile->taxType)->toBe(TaxType::Net)->and($profile->distanceSalesPrinciple)->toBeNull()
        ->and($profile->businessFeatures)->toBe(['INVOICING', 'INVOICING_PRO', 'BOOKKEEPING']);
});

it('reads a payment whose open amount is quoted or numeric', function ($amount, $value) {
    Http::fakeSequence()->push(str_replace('"1337.00"', $amount, fixtureBody('payments-get')));
    $payment = LexwareOffice::payments()->get(EXAMPLE_ID);
    expectCall('GET', 'payments/'.EXAMPLE_ID);
    expect($payment->openAmount->value)->toBe($value)->and($payment->paymentStatus)->toBe(PaymentStatus::OpenRevenue)
        ->and($payment->voucherType)->toBe(VoucherType::SalesInvoice)
        ->and($payment->paymentItems[1]->amount->value)->toBe('39.99')
        ->and($payment->paymentItems[1]->paymentItemType)->toBe(PaymentItemType::ManualPayment);
})->with([['"1337.00"', '1337.00'], ['200.00', '200.00'], ['0', '0']]);

it('keeps every other payment amount strictly numeric', function () {
    expect(fn () => PaymentItem::fromJson('{"paymentItemType":"cashDiscount","postingDate":"2023","amount":"1","currency":"EUR"}'))->toThrow(JsonException::class);
    Http::fakeSequence()->push(str_replace('"1337.00"', '"open"', fixtureBody('payments-get')));
    expect(fn () => LexwareOffice::payments()->get(EXAMPLE_ID))->toThrow(LexwareOfficeException::class);
    expect(new Payment(new Decimal('1.50'), 'EUR', PaymentStatus::Balanced, VoucherType::Invoice, VoucherStatus::Paid)->openAmount->value)->toBe('1.50');
});

it('sorts recurring templates and reads the reduced list entries', function () {
    Http::fakeSequence()->push(fixtureBody('recurring-templates-list'))->push(fixtureBody('recurring-templates-list'));
    $templates = LexwareOffice::recurringTemplates()->list(RecurringTemplateSort::NextExecutionDate, SortDirection::Ascending, 1)->all();
    expect(sentQuery())->toBe(['sort' => 'nextExecutionDate,ASC', 'page' => '0', 'size' => '1'])
        ->and($templates[0]->lineItems)->toBeNull()
        ->and($templates[0]->recurringTemplateSettings->executionInterval)->toBe(ExecutionInterval::Quarterly)
        ->and($templates[0]->recurringTemplateSettings->executionStatus)->toBe(ExecutionStatus::Paused);
    LexwareOffice::recurringTemplates()->list()->all();
    expect(sentQuery())->toBe(['page' => '0', 'size' => '25']);
});

it('queries every voucher by default and sends each voucherlist filter once', function () {
    Http::fakeSequence()->push(fixtureBody('voucherlist-list'))->push(fixtureBody('voucherlist-list'));
    $entries = LexwareOffice::voucherlist()->list()->all();
    expect(sentQuery())->toBe(['voucherType' => 'any', 'voucherStatus' => 'any', 'page' => '0', 'size' => '25'])
        ->and($entries)->toHaveCount(3)->and($entries[0]->contactId)->toBeNull()
        ->and($entries[0]->openAmount->value)->toBe('80.04')->and($entries[2]->voucherStatus)->toBe('overdue');
    LexwareOffice::voucherlist()->list([VoucherType::PurchaseInvoice, VoucherType::Invoice], [VoucherStatus::Open, VoucherStatus::SepaDebit],
        false, EXAMPLE_ID, '2023-01-01', '2023-01-31', '2023-02-01', '2023-02-28', '2023-03-01', '2023-03-31',
        'A & <B>', VoucherlistSort::VoucherNumber, SortDirection::Ascending, 250)->all();
    expect(sentQuery())->toBe(['voucherType' => 'purchaseinvoice,invoice', 'voucherStatus' => 'open,sepadebit', 'archived' => 'false',
        'contactId' => EXAMPLE_ID, 'voucherDateFrom' => '2023-01-01', 'voucherDateTo' => '2023-01-31',
        'createdDateFrom' => '2023-02-01', 'createdDateTo' => '2023-02-28', 'updatedDateFrom' => '2023-03-01', 'updatedDateTo' => '2023-03-31',
        'voucherNumber' => 'A &amp; &lt;B&gt;', 'sort' => 'voucherNumber,ASC', 'page' => '0', 'size' => '250']);
});

it('keeps voucherlist types and statuses added by Lexware', function () {
    $page = fixtureData('voucherlist-list');
    $page['content'][0]['voucherType'] = 'futuretype';
    $page['content'][0]['voucherStatus'] = 'futurestatus';
    Http::fakeSequence()->push($page);
    $entry = LexwareOffice::voucherlist()->list()->first();
    expect($entry->voucherType)->toBe('futuretype')->and($entry->voucherStatus)->toBe('futurestatus');
});

it('rejects an overdue combination and an invalid contact before HTTP', function () {
    expect(fn () => LexwareOffice::voucherlist()->list(statuses: [VoucherStatus::Overdue, VoucherStatus::Open]))->toThrow(InvalidArgumentException::class)
        ->and(fn () => LexwareOffice::voucherlist()->list(contactId: 'invalid'))->toThrow(InvalidArgumentException::class);
    Http::assertNothingSent();
});

it('updates a voucher only with a version and its file list', function () {
    $voucher = fn (?int $version, ?array $files) => new Voucher(VoucherType::SalesInvoice, TaxType::Gross, $version, voucherStatus: VoucherStatus::Open, files: $files);
    foreach ([[null, []], [-1, []], [1, null]] as $arguments) {
        expect(fn () => LexwareOffice::vouchers()->update(EXAMPLE_ID, $voucher(...$arguments)))->toThrow(InvalidArgumentException::class);
    }
    expect(fn () => LexwareOffice::vouchers()->create($voucher(0, null)))->toThrow(InvalidArgumentException::class);
    Http::assertNothingSent();

    Http::fakeSequence()->push(fixtureBody('vouchers-create-response'));
    LexwareOffice::vouchers()->update(EXAMPLE_ID, $voucher(1, []));
    expect(expectCall('PUT', 'vouchers/'.EXAMPLE_ID)->body())
        ->toBe('{"type":"salesinvoice","taxType":"gross","version":1,"voucherStatus":"open","files":[]}');
});

it('keeps voucher amounts exact and omits read-only fields', function () {
    $voucher = Voucher::fromJson(fixtureBody('vouchers-get'));
    expect($voucher->totalTaxAmount->value)->toBe('19.00')->and($voucher->voucherItems[0])->toBeInstanceOf(VoucherItem::class);
    Http::fakeSequence()->push(fixtureBody('vouchers-create-response'));
    LexwareOffice::vouchers()->update(EXAMPLE_ID, $voucher);
    $request = expectCall('PUT', 'vouchers/'.EXAMPLE_ID);
    expect($request->body())->toContain('"totalTaxAmount":19.00')
        ->and($request->data())->not->toHaveKeys(['id', 'organizationId', 'createdDate', 'updatedDate']);
});

it('assigns an uploaded file to a voucher without the type part', function () {
    Http::fakeSequence()->push(['id' => EXAMPLE_ID], 202);
    $file = LexwareOffice::vouchers()->uploadFile(EXAMPLE_ID, '/tmp/receipt.xml', '<x/>');
    $body = expectCall('POST', 'vouchers/'.EXAMPLE_ID.'/files')->body();
    expect($file->id)->toBe(EXAMPLE_ID)
        ->and($body)->toContain("filename=\"receipt.xml\"\r\nContent-Type: application/xml\r\n\r\n<x/>\r\n--")
        ->and($body)->toEndWith("--\r\n")->not->toContain('name="type"');
});
