<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use KirchDev\LexwareOffice\Client;
use KirchDev\LexwareOffice\Data\Article;
use KirchDev\LexwareOffice\Data\Contact;
use KirchDev\LexwareOffice\Data\CreditNote;
use KirchDev\LexwareOffice\Data\EventSubscription;
use KirchDev\LexwareOffice\Data\Invoice;
use KirchDev\LexwareOffice\Data\Quotation;
use KirchDev\LexwareOffice\Data\SubscriptionInput;
use KirchDev\LexwareOffice\Enums\ArticleType;
use KirchDev\LexwareOffice\Enums\MediaType;
use KirchDev\LexwareOffice\Exceptions\SubscriptionReplacementFailed;
use KirchDev\LexwareOffice\Exceptions\Validation;
use KirchDev\LexwareOffice\Facades\LexwareOffice;

it('resolves the facade and injected client to the same singleton', function () {
    expect(LexwareOffice::getFacadeRoot())->toBe(app(Client::class));
    $this->postJson('/webhooks/lexware-office', [])->assertNotFound();
});

it('reads each resource from its documented endpoint', function ($accessor, $path, $class) {
    Http::fakeSequence()->push(fixtureBody($path.'-get'));
    $record = LexwareOffice::{$accessor}()->get(EXAMPLE_ID);
    expectCall('GET', $path.'/'.EXAMPLE_ID);
    expect($record)->toBeInstanceOf($class)
        ->and($record->id ?? $record->subscriptionId)->toBe(fixtureData($path.'-get')['id'] ?? fixtureData($path.'-get')['subscriptionId']);
})->with([
    ['contacts', 'contacts', Contact::class], ['articles', 'articles', Article::class],
    ['invoices', 'invoices', Invoice::class], ['quotations', 'quotations', Quotation::class],
    ['creditNotes', 'credit-notes', CreditNote::class], ['eventSubscriptions', 'event-subscriptions', EventSubscription::class],
]);

it('posts documented writable fields and reads the action result', function ($accessor, $path, $class) {
    $fixture = $path.'-create-request';
    $data = $class::fromJson(fixtureBody($fixture));
    Http::fakeSequence()->push(fixtureBody($path.'-create-response'), 201);
    $result = LexwareOffice::{$accessor}()->create($data);
    $request = expectCall('POST', $path);
    $expected = json_decode(fixtureBody($fixture));
    // The sample POST bodies contain some fields the property tables mark read-only.
    unset($expected->archived, $expected->organizationId);
    if ($path === 'quotations') {
        unset($expected->version, $expected->taxAmounts, $expected->totalPrice->totalNetAmount,
            $expected->totalPrice->totalGrossAmount, $expected->totalPrice->totalTaxAmount);
        foreach ($expected->lineItems as $item) {
            unset($item->lineItemAmount);
            foreach ($item->subItems ?? [] as $subItem) {
                unset($subItem->lineItemAmount);
            }
        }
    }
    expect(json_decode($request->body()))->toEqual($expected)
        ->and($result->id)->toBe(fixtureData($path.'-create-response')['id'])
        ->and($request->hasHeader('Content-Type', 'application/json'))->toBeTrue();
})->with([
    ['contacts', 'contacts', Contact::class], ['articles', 'articles', Article::class],
    ['invoices', 'invoices', Invoice::class], ['quotations', 'quotations', Quotation::class],
    ['creditNotes', 'credit-notes', CreditNote::class], ['eventSubscriptions', 'event-subscriptions', SubscriptionInput::class],
]);

it('updates with the supplied version and full writable contact or article', function ($path, $source, $class) {
    $data = $class::fromJson(fixtureBody($source));
    $resultFixture = $path === 'contacts' ? 'contacts-create-response' : 'articles-update-response';
    Http::fakeSequence()->push(fixtureBody($resultFixture));
    $result = LexwareOffice::{$path}()->update(EXAMPLE_ID, $data);
    $request = expectCall('PUT', $path.'/'.EXAMPLE_ID);
    expect($request['version'])->toBe(1)->and($result->id)->toBe(fixtureData($resultFixture)['id']);
    if ($path === 'contacts') {
        expect(json_decode($request->body())->roles->customer)->toEqual((object) [])
            ->and($request['company'])->toEqual(fixtureData($source)['company'])
            ->and($request['addresses'])->toEqual(fixtureData($source)['addresses'])
            ->and($request['phoneNumbers'])->toEqual(fixtureData($source)['phoneNumbers']);
    } else {
        expect($request->data())->toEqual(fixtureData($source))->and($request->body())->toContain('"netPrice":61.90');
    }
})->with([['contacts', 'contacts-company', Contact::class], ['articles', 'articles-update-request', Article::class]]);

it('iterates pages lazily and keeps the filters on each request', function ($resource) {
    $first = fixtureData($resource.'-list');
    $first['last'] = false;
    $last = fixtureData($resource.'-list');
    $last['number'] = 1;
    Http::fakeSequence()->push($first)->push($last);
    $items = $resource === 'contacts'
        ? LexwareOffice::contacts()->list(name: 'A & B', customer: false, size: 2)
        : LexwareOffice::articles()->list(type: ArticleType::Product, size: 2);
    Http::assertNothingSent();
    $iterator = $items->getIterator();
    expect($iterator->current()->id)->toBe($first['content'][0]['id']);
    Http::assertSentCount(1);
    expect(iterator_to_array($iterator))->toHaveCount(4);
    foreach (Http::recorded() as $page => [$request]) {
        parse_str(parse_url($request->url(), PHP_URL_QUERY), $query);
        expect($query)->toBe(($resource === 'contacts' ? ['name' => 'A &amp; B', 'customer' => 'false'] : ['type' => 'PRODUCT']) + ['page' => (string) $page, 'size' => '2']);
    }
})->with(['contacts', 'articles']);

it('deletes an article or subscription', function ($accessor, $path) {
    Http::fakeSequence()->push('', 204);
    LexwareOffice::{$accessor}()->delete(EXAMPLE_ID);
    expectCall('DELETE', $path.'/'.EXAMPLE_ID);
})->with([['articles', 'articles'], ['eventSubscriptions', 'event-subscriptions']]);

it('lists all subscriptions in one request', function () {
    Http::fakeSequence()->push(fixtureBody('event-subscriptions-list'));
    $list = LexwareOffice::eventSubscriptions()->list();
    expectCall('GET', 'event-subscriptions');
    expect($list[0]->subscriptionId)->toBe(fixtureData('event-subscriptions-get')['subscriptionId']);
});

it('replaces a subscription and returns its new id', function () {
    Http::fakeSequence()->push('', 204)->push(fixtureBody('event-subscriptions-create-response'), 201);
    $result = LexwareOffice::eventSubscriptions()->update(EXAMPLE_ID, SubscriptionInput::fromJson(fixtureBody('event-subscriptions-create-request')));
    expect(Http::recorded()->first()[0]->method())->toBe('DELETE');
    expect(Http::recorded()->first()[0]->url())->toEndWith('/event-subscriptions/'.EXAMPLE_ID);
    expect(expectCall('POST', 'event-subscriptions')->data())->toEqual(fixtureData('event-subscriptions-create-request'))
        ->and($result->id)->toBe(fixtureData('event-subscriptions-create-response')['id']);
});

it('reports an interrupted replacement with the deleted id and original issues', function () {
    Http::fakeSequence()->push('', 204)->push(fixtureBody('error-codes-regular-error-response'), 406);
    expect(fn () => LexwareOffice::eventSubscriptions()->update(EXAMPLE_ID, SubscriptionInput::fromJson(fixtureBody('event-subscriptions-create-request'))))
        ->toThrow(function (SubscriptionReplacementFailed $e) {
            expect($e->deletedId)->toBe(EXAMPLE_ID)->and($e->getPrevious())->toBeInstanceOf(Validation::class);
        });
});

it('finalizes or pursues sales vouchers and renders their documents', function ($accessor, $path, $class) {
    Http::fakeSequence()->push(fixtureBody($path.'-create-response'), 201)->push(fixtureBody($path.'-document'));
    $resource = LexwareOffice::{$accessor}();
    $params = $path === 'quotations' ? [] : ['precedingSalesVoucherId' => EXAMPLE_ID];
    $resource->create($class::fromJson(fixtureBody($path.'-create-request')), true, ...$params);
    expectCall('POST', $path.'?'.http_build_query(['finalize' => 'true'] + $params));
    $doc = $resource->renderDocument(EXAMPLE_ID);
    expectCall('GET', $path.'/'.EXAMPLE_ID.'/document');
    expect($doc->documentFileId)->toBe(fixtureData($path.'-document')['documentFileId']);
})->with([['invoices', 'invoices', Invoice::class], ['quotations', 'quotations', Quotation::class], ['creditNotes', 'credit-notes', CreditNote::class]]);

it('uploads a binary multipart voucher and receives both ids', function () {
    Http::fakeSequence()->push(fixtureBody('files-upload'), 202);
    $bytes = "%PDF-\x00\xff";
    $response = LexwareOffice::files()->upload('sample.pdf', $bytes);
    $request = expectCall('POST', 'files');
    expect($request->body())->toContain('name="file"; filename="sample.pdf"', $bytes)
        ->and($request->body())->toContain('name="type"', 'voucher')
        ->and($response->id)->toBe(fixtureData('files-upload')['id'])
        ->and($response->voucherId)->toBe(fixtureData('files-upload')['voucherId']);
});

it('downloads exact bytes and response headers', function ($accessor, $path) {
    $bytes = "%PDF-\x00\xff";
    Http::fakeSequence()->push($bytes, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="office.pdf"']);
    $file = LexwareOffice::{$accessor}()->download(EXAMPLE_ID, MediaType::Pdf);
    $request = expectCall('GET', $path);
    expect($request->hasHeader('Accept', 'application/pdf'))->toBeTrue()
        ->and($file->contents)->toBe($bytes)->and($file->contentType)->toBe('application/pdf')
        ->and($file->contentDisposition)->toContain('office.pdf');
})->with([['files', 'files/'.EXAMPLE_ID], ['invoices', 'invoices/'.EXAMPLE_ID.'/file'], ['quotations', 'quotations/'.EXAMPLE_ID.'/file'], ['creditNotes', 'credit-notes/'.EXAMPLE_ID.'/file']]);

it('encodes HTML characters in contact searches and leaves article filters alone', function ($search, $sent) {
    $empty = ['number' => 0, 'last' => true, 'content' => []];
    Http::fakeSequence()->push($empty)->push($empty);
    LexwareOffice::contacts()->list(name: $search, email: $search)->all();
    parse_str(parse_url(Http::recorded()->last()[0]->url(), PHP_URL_QUERY), $contacts);
    LexwareOffice::articles()->list(articleNumber: $search)->all();
    parse_str(parse_url(Http::recorded()->last()[0]->url(), PHP_URL_QUERY), $articles);
    expect($contacts)->toMatchArray(['name' => $sent, 'email' => $sent])->and($articles['articleNumber'])->toBe($search);
})->with([['johnson & partner', 'johnson &amp; partner'], ['a<b>c', 'a&lt;b&gt;c'], ['johnson &amp; partner', 'johnson &amp; partner'], ['Müller "x"', 'Müller "x"']]);
