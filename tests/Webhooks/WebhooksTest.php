<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use KirchDev\LexwareOffice\Enums\EventType;
use KirchDev\LexwareOffice\Events\ContactCreated;
use KirchDev\LexwareOffice\Events\WebhookReceived;

function signatureFixture(): string
{
    return preg_replace('/\s+/', '', file_get_contents(__DIR__.'/../fixtures/webhook-signature.txt'));
}

it('answers the subscription TLS probe without dispatching', function () {
    Event::fake();
    $this->call('HEAD', '/hooks/accounting')->assertNoContent();
    Event::assertNotDispatched(WebhookReceived::class);
});

it('verifies the official signature and dispatches generic and typed events', function ($pretty) {
    $payload = fixtureBody('webhook-signed');
    if ($pretty) {
        $payload = json_encode(json_decode($payload), JSON_PRETTY_PRINT);
    }
    Event::fake();
    $this->call('POST', '/hooks/accounting', server: ['HTTP_X_LXO_SIGNATURE' => signatureFixture()], content: $payload)->assertNoContent();
    foreach ([WebhookReceived::class, ContactCreated::class] as $class) {
        Event::assertDispatched($class, fn ($event) => $event->payload->resourceId === fixtureData('webhook-signed')['resourceId']);
    }
})->with([false, true]);

it('rejects missing, invalid and tampered signatures before dispatching', function ($header, $file) {
    Event::fake();
    $this->call('POST', '/hooks/accounting', server: ['HTTP_X_LXO_SIGNATURE' => $header ?? signatureFixture()], content: fixtureBody($file))->assertUnauthorized();
    Event::assertNotDispatched(WebhookReceived::class);
    Event::assertNotDispatched(ContactCreated::class);
})->with([['', 'webhook-signed'], ['%', 'webhook-signed'], [null, 'webhook-contact']]);

it('rejects a genuine webhook for an unconfigured organization', function () {
    config(['lexware-office.webhook_organization_id' => 'another-organization']);
    Event::fake();
    $this->call('POST', '/hooks/accounting', server: ['HTTP_X_LXO_SIGNATURE' => signatureFixture()], content: fixtureBody('webhook-signed'))->assertForbidden();
    Event::assertNotDispatched(WebhookReceived::class);
});

it('dispatches every documented event and keeps unknown signed event names', function () {
    $private = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
    $file = tempnam(sys_get_temp_dir(), 'lexware-pub');
    try {
        file_put_contents($file, openssl_pkey_get_details($private)['key']);
        config(['lexware-office.webhook_public_key_path' => $file]);
        foreach ([...array_column(EventType::cases(), 'value'), 'future.event'] as $name) {
            Event::fake();
            $data = fixtureData('webhook-contact');
            $data['eventType'] = $name;
            $payload = json_encode($data);
            openssl_sign($payload, $signature, $private, OPENSSL_ALGO_SHA512);
            $this->call('POST', '/hooks/accounting', server: ['HTTP_X_LXO_SIGNATURE' => base64_encode($signature)], content: $payload)->assertNoContent();
            Event::assertDispatchedTimes(WebhookReceived::class, 1);
            if ($type = EventType::tryFrom($name)) {
                Event::assertDispatchedTimes('KirchDev\\LexwareOffice\\Events\\'.$type->name, 1);
            }
        }
        Event::fake();
        openssl_sign('{}', $signature, $private, OPENSSL_ALGO_SHA512);
        $this->call('POST', '/hooks/accounting', server: ['HTTP_X_LXO_SIGNATURE' => base64_encode($signature)], content: '{}')->assertBadRequest();
        Event::assertNotDispatched(WebhookReceived::class);
    } finally {
        unlink($file);
    }
});

it('accepts the official sample with blank optional webhook settings', function () {
    config(['lexware-office.webhook_organization_id' => '  ', 'lexware-office.webhook_public_key_path' => '']);
    $this->call('POST', '/hooks/accounting', server: ['HTTP_X_LXO_SIGNATURE' => signatureFixture()], content: fixtureBody('webhook-signed'))->assertNoContent();
});

it('requires canonical padded standard base64', function (string $mutation) {
    $signature = signatureFixture();
    $header = match ($mutation) {
        'unpadded' => rtrim($signature, '='),
        'whitespace' => substr_replace($signature, "\t", 10, 0),
        'extra-padding' => $signature.'=',
        'url-safe' => strtr($signature, '+/', '-_'),
        'pad-bits' => substr($signature, 0, -2).'t=',
    };
    if ($mutation === 'pad-bits') {
        expect(base64_decode($header, true))->toBe(base64_decode($signature, true));
    }
    Event::fake();
    $this->call('POST', '/hooks/accounting', server: ['HTTP_X_LXO_SIGNATURE' => $header], content: fixtureBody('webhook-signed'))->assertUnauthorized();
    Event::assertNotDispatched(WebhookReceived::class);
})->with(['unpadded', 'whitespace', 'extra-padding', 'url-safe', 'pad-bits']);

it('rejects a non-RSA override as a configuration error', function () {
    $file = tempnam(sys_get_temp_dir(), 'lex-key');
    $private = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
    try {
        file_put_contents($file, openssl_pkey_get_details($private)['key']);
        config(['lexware-office.webhook_public_key_path' => $file]);
        $this->withoutExceptionHandling();
        expect(fn () => $this->call('POST', '/hooks/accounting', server: ['HTTP_X_LXO_SIGNATURE' => signatureFixture()], content: fixtureBody('webhook-signed')))->toThrow(InvalidArgumentException::class, 'RSA public key');
    } finally {
        unlink($file);
    }
});

it('rejects duplicate signature headers before dispatch', function () {
    Event::fake();
    $this->call('POST', '/hooks/accounting', server: ['HTTP_X_LXO_SIGNATURE' => [signatureFixture(), signatureFixture()]], content: fixtureBody('webhook-signed'))->assertUnauthorized();
    Event::assertNotDispatched(WebhookReceived::class);
});
