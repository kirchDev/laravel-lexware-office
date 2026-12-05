<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use KirchDev\LexwareOffice\Data\Article;
use KirchDev\LexwareOffice\Data\CreditNote;
use KirchDev\LexwareOffice\Data\Decimal;
use KirchDev\LexwareOffice\Data\Invoice;
use KirchDev\LexwareOffice\Data\Person;
use KirchDev\LexwareOffice\Data\SubscriptionInput;
use KirchDev\LexwareOffice\Enums\EventType;
use KirchDev\LexwareOffice\Exceptions\LexwareOfficeException;
use KirchDev\LexwareOffice\Exceptions\Server;
use KirchDev\LexwareOffice\Exceptions\Validation;
use KirchDev\LexwareOffice\Facades\LexwareOffice;
use KirchDev\LexwareOffice\Support\Json;
use KirchDev\LexwareOffice\Support\RetryAfter;
use KirchDev\LexwareOffice\Support\Settings;

function withPackageEnvironment(array $variables, Closure $test): void
{
    $previous = [];
    foreach ($variables as $key => $value) {
        $previous[$key] = $_ENV[$key] ?? null;
        $_ENV[$key] = $value;
    }
    try {
        $test(require __DIR__.'/../../config/lexware-office.php');
    } finally {
        foreach ($previous as $key => $value) {
            if ($value === null) {
                unset($_ENV[$key]);
            } else {
                $_ENV[$key] = $value;
            }
        }
    }
}

it('parses off switches before route registration and write retries', function () {
    withPackageEnvironment(['LEXWARE_OFFICE_RETRY_WRITES' => 'off', 'LEXWARE_OFFICE_WEBHOOK_ENABLED' => 'off',
        'LEXWARE_OFFICE_REQUESTS_PER_SECOND' => '02', 'LEXWARE_OFFICE_WEBHOOK_ORGANIZATION_ID' => '  ',
        'LEXWARE_OFFICE_WEBHOOK_PUBLIC_KEY_PATH' => '', 'LEXWARE_OFFICE_CACHE_STORE' => ' '], function ($settings) {
            expect($settings['webhook_enabled'])->toBeFalse()->and($settings['retry_writes'])->toBeFalse()
                ->and($settings['requests_per_second'])->toBe(2)->and($settings['webhook_organization_id'])->toBeNull()
                ->and($settings['webhook_public_key_path'])->toBeNull()->and($settings['cache_store'])->toBeNull();
            config(['lexware-office.retry_writes' => $settings['retry_writes'], 'lexware-office.webhook_enabled' => 'off']);
            require __DIR__.'/../../routes/webhooks.php';
            $this->postJson('/webhooks/lexware-office', [])->assertNotFound();
            Http::fakeSequence()->push('', 504)->push(fixtureBody('articles-create-response'), 201);
            expect(fn () => LexwareOffice::articles()->create(Article::fromJson(fixtureBody('articles-create-request'))))->toThrow(Server::class);
            Http::assertSentCount(1);
        });
});

it('rejects invalid environment types before HTTP', function ($key, $value) {
    expect(fn () => withPackageEnvironment(['LEXWARE_OFFICE_'.$key => $value], fn () => null))->toThrow(InvalidArgumentException::class);
    Http::assertNothingSent();
})->with([['RETRY_WRITES', 'sometimes'], ['WEBHOOK_ENABLED', 'null'], ['WEBHOOK_ENABLED', '(null)'], ['MAX_RETRIES', 'empty'], ['TIMEOUT', '(empty)'], ['MAX_RETRIES', '2147483648'], ['WEBHOOK_ENABLED', '2'], ['REQUESTS_PER_SECOND', 'fast'], ['TIMEOUT', '0'], ['MAX_RETRIES', '-1'], ['RETRY_DELAY_MS', '1.5'], ['TIMEOUT', str_repeat('9', 25)], ['BASE_URL', 'https://example.test/x?q=v']]);

it('keeps bearer credentials out of pacing failures and their causes', function () {
    $old = ini_set('zend.exception_ignore_args', '0');
    $secret = 'fake-private-key-746dd7';
    config(['lexware-office.api_key' => $secret, 'lexware-office.requests_per_second' => 2, 'lexware-office.cache_store' => 'missing-store']);
    try {
        LexwareOffice::contacts()->get(EXAMPLE_ID);
        $this->fail('Expected cache lookup to fail.');
    } catch (InvalidArgumentException $e) {
        do {
            expect((string) $e)->not->toContain($secret);
            foreach ($e->getTrace() as $frame) {
                if (str_starts_with($frame['class'] ?? '', 'KirchDev\\LexwareOffice\\')) {
                    expect(print_r($frame['args'] ?? [], true))->not->toContain($secret);
                }
            }
        } while ($e = $e->getPrevious());
    } finally {
        ini_set('zend.exception_ignore_args', $old);
    }
    Http::assertNothingSent();
});

it('rejects a discard store whether configured explicitly or by default', function ($explicit) {
    config(['cache.default' => 'discard', 'cache.stores.discard' => ['driver' => 'null'],
        'lexware-office.cache_store' => $explicit ? 'discard' : null, 'lexware-office.requests_per_second' => 2]);
    expect(fn () => LexwareOffice::articles()->get(EXAMPLE_ID))->toThrow(InvalidArgumentException::class, 'stateful cache');
    Http::assertNothingSent();
})->with([true, false]);

it('normalizes only the final gateway path segment when loading the client', function ($input, $root) {
    withPackageEnvironment(['LEXWARE_OFFICE_BASE_URL' => $input], function ($settings) use ($root) {
        config(['lexware-office.base_url' => $settings['base_url']]);
        expect(Settings::baseUrl($root))->toBe($root);
        Http::fakeSequence()->push(fixtureBody('contacts-get'));
        LexwareOffice::contacts()->get(EXAMPLE_ID);
        expect(Http::recorded()->first()[0]->url())->toBe($root.'contacts/'.EXAMPLE_ID);
    });
})->with([
    ['https://v1/', 'https://v1/v1/'],
    ['https://v1:8080', 'https://v1:8080/v1/'],
    ['https://example.test/gateway/v1/', 'https://example.test/gateway/v1/'],
    ['https://example.test/gateway/v1', 'https://example.test/gateway/v1/'],
    ['https://example.test/gateway///', 'https://example.test/gateway/v1/'],
    ['https://example.test/gateway/v1/v1///', 'https://example.test/gateway/v1/v1/'],
    ['https://example.test/gateway/v10', 'https://example.test/gateway/v10/v1/'],
]);

it('rejects an unusable callback port before deleting the current subscription', function ($url) {
    Http::fake();
    expect(fn () => LexwareOffice::eventSubscriptions()->update(EXAMPLE_ID, new SubscriptionInput(EventType::ContactCreated, $url)))
        ->toThrow(InvalidArgumentException::class);
    Http::assertNothingSent();
})->with(['https://example.test:0/callback', 'https://example.test:00', 'https://example.test:/callback',
    'https://example.test:', 'https://[::1]:/callback', 'https://[::1]:0/callback']);

it('bounds Retry-After and ignores relative dates or invalid dates', function () {
    $now = strtotime('2030-01-01T00:00:00Z');
    expect(RetryAfter::milliseconds(str_repeat('9', 100), $now))->toBe(2147483000);
    foreach (['next Thursday', '+3', '-1', '1.5', 'Wed, 01 Jan 2030 00:00:08 GMT', 'Thu, 31 Feb 2030 00:00:08 GMT', 'Tue, 01 Jan 2030 00:00:08 PST'] as $header) {
        expect(RetryAfter::milliseconds($header, $now))->toBe(0);
    }
    Sleep::fake();
    Http::fakeSequence()->push('', 429, ['Retry-After' => 'next Thursday'])->push(fixtureBody('contacts-get'));
    LexwareOffice::contacts()->get(EXAMPLE_ID);
    Sleep::assertSequence([Sleep::usleep(500000)]);
});

it('rejects unsupported line-item fields before creating a voucher', function ($resource, $field, $value) {
    $credit = $resource === 'creditNotes';
    $payload = fixtureData(($credit ? 'credit-notes' : 'invoices').'-create-request');
    $payload['lineItems'][0][$field] = $value;
    $data = ($credit ? CreditNote::class : Invoice::class)::fromJson(json_encode($payload));
    expect(fn () => LexwareOffice::{$resource}()->create($data))->toThrow(InvalidArgumentException::class);
    Http::assertNothingSent();
})->with([['invoices', 'subItems', []], ['invoices', 'alternative', false], ['invoices', 'optional', false],
    ['creditNotes', 'subItems', []], ['creditNotes', 'alternative', false], ['creditNotes', 'optional', false], ['creditNotes', 'discountPercentage', 0]]);

it('preserves voucher-level discounts on credit notes', function () {
    $data = fixtureData('credit-notes-create-request');
    $data['totalPrice']['totalDiscountPercentage'] = 0;
    Http::fakeSequence()->push(fixtureBody('credit-notes-create-response'));
    LexwareOffice::creditNotes()->create(CreditNote::fromJson(json_encode($data)));
    expect(Http::recorded()->first()[0]['totalPrice']['totalDiscountPercentage'])->toBe(0);
});

it('preserves error objects lists and exact numeric tokens and selects only issue objects', function () {
    Http::fakeSequence()->push('{"traceId":"trace","IssueList":[[],1,"text",null,{"additionalData":{},"args":[],"amount":9007199254740993.125,"signedZero":-0}]}', 406);
    expect(fn () => LexwareOffice::articles()->get(EXAMPLE_ID))->toThrow(function (Validation $e) {
        expect($e->error->traceId)->toBe('trace')->and($e->error->IssueList)->toHaveCount(5);
        [$issue] = $e->issues();
        expect($e->issues())->toHaveCount(1)->and($issue)->toBe($e->error->IssueList[4])
            ->and($issue->additionalData)->toEqual(new stdClass)->and($issue->args)->toBe([])
            ->and($issue->amount)->toBeInstanceOf(Decimal::class)->and($issue->amount->value)->toBe('9007199254740993.125')
            ->and($issue->signedZero->value)->toBe('-0');
    });
});

it('keeps numeric tokens distinct from strings and preserves negative zero', function () {
    expect(fn () => Person::fromJson('{"lastName":3.15}'))->toThrow(JsonException::class);
    expect(Person::fromJson('{"lastName":"3.15"}')->lastName)->toBe('3.15');
    $body = fixtureBody('articles-create-request');
    expect(fn () => Article::fromJson(str_replace('61.90', '"61.90"', $body)))->toThrow(JsonException::class);
    expect(Json::encode(Article::fromJson(str_replace('61.90', '-0', $body))))->toContain('"netPrice":-0');
});

it('retains the response status on malformed records envelopes and individual items', function ($case, $json, $status) {
    Http::fakeSequence()->push($json, $status);
    expect(fn () => match ($case) {
        'contact' => LexwareOffice::contacts()->get(EXAMPLE_ID),
        'page' => LexwareOffice::articles()->list()->all(),
        'subscription' => LexwareOffice::eventSubscriptions()->list(),
        'upload' => LexwareOffice::files()->upload('sample.pdf', 'pdf'),
    })->toThrow(fn (LexwareOfficeException $e) => expect($e->status)->toBe($status));
    Http::assertSentCount(1);
})->with([['contact', '{}', 200], ['page', '{}', 203], ['page', '{"content":[{}],"number":0,"last":true}', 200],
    ['subscription', '{}', 202], ['subscription', '{"content":[false]}', 200], ['upload', '{}', 202]]);

it('stops at an empty final page and rejects an empty nonterminal page immediately', function ($last) {
    Http::fakeSequence()->push(['number' => 0, 'last' => $last, 'content' => []], 203);
    if ($last) {
        expect(LexwareOffice::contacts()->list()->all())->toBe([]);
    } else {
        expect(fn () => LexwareOffice::contacts()->list()->all())->toThrow(fn (LexwareOfficeException $e) => expect($e->status)->toBe(203));
    }
    Http::assertSentCount(1);
})->with([false, true]);

it('validates preceding voucher IDs and omits the empty reference', function ($resource, $path, $class) {
    $data = $class::fromJson(fixtureBody($path.'-create-request'));
    expect(fn () => LexwareOffice::{$resource}()->create($data, precedingSalesVoucherId: 'invalid'))->toThrow(InvalidArgumentException::class);
    Http::assertNothingSent();
    Http::fakeSequence()->push(fixtureBody($path.'-create-response'));
    LexwareOffice::{$resource}()->create($data, precedingSalesVoucherId: '');
    expectCall('POST', $path);
})->with([['invoices', 'invoices', Invoice::class], ['creditNotes', 'credit-notes', CreditNote::class]]);

it('keeps manifest descriptions and sales download guidance in sync', function () {
    $root = dirname(__DIR__, 2);
    $description = json_decode(file_get_contents($root.'/composer.json'))->description;
    expect(json_decode(file_get_contents($root.'/package.json'))->description)->toBe($description);
    $guide = file_get_contents($root.'/docs/1.guides/2.download-documents.md');
    expect($guide)->toContain('deprecated', '/{group}/{id}/file', '/document', '/files/{id}');
});
