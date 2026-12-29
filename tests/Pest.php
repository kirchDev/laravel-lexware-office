<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use KirchDev\LexwareOffice\Tests\TestCase;
use KirchDev\LexwareOffice\Tests\WebhookTestCase;

pest()->extend(TestCase::class)->in('Feature');
pest()->extend(WebhookTestCase::class)->in('Webhooks');

const EXAMPLE_ID = 'e9066f04-8cc7-4616-93f8-ac9ecc8479c8';

function fixtureBody(string $name): string
{
    return file_get_contents(__DIR__.'/fixtures/'.$name.'.json');
}

function fixtureData(string $name): array
{
    return json_decode(fixtureBody($name), true, flags: JSON_THROW_ON_ERROR);
}

function signatureFixture(): string
{
    return preg_replace('/\s+/', '', file_get_contents(__DIR__.'/fixtures/webhook-signature.txt'));
}

function expectCall(string $method, string $path): Request
{
    $request = Http::recorded()->last()[0];
    expect($request->method())->toBe($method)
        ->and($request->url())->toBe('https://api.lexware.io/v1/'.$path)
        ->and($request->hasHeader('Authorization', 'Bearer fixture-token'))->toBeTrue();

    return $request;
}
