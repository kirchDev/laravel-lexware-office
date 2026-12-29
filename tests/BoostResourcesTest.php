<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use KirchDev\LexwareOffice\Data\UnitPrice;
use KirchDev\LexwareOffice\Exceptions\Unauthorized;
use KirchDev\LexwareOffice\Tests\WebhookTestCase;
use League\CommonMark\Extension\FrontMatter\FrontMatterExtension;

pest()->extend(WebhookTestCase::class);

const BOOST_ROOT = __DIR__.'/../resources/boost';
const BOOST_SKILL = BOOST_ROOT.'/skills/lexware-office-development/SKILL.md';

function runBoostExample(string $name, array $inputs = []): mixed
{
    // Keep every published PHP block accounted for, including newly added examples.
    preg_match_all('/^```php\R(.*?)^```$/ms', file_get_contents(BOOST_SKILL), $blocks);
    $examples = array_combine(['invoice', 'price', 'profile', 'webhook'], $blocks[1]);

    $file = tempnam(sys_get_temp_dir(), 'lexware-example-');
    try {
        file_put_contents($file, "<?php\n".$examples[$name]);

        return File::getRequire($file, $inputs);
    } finally {
        unlink($file);
    }
}

it('renders the Boost discovery guideline and exposes a matching skill', function () {
    $guideline = Blade::render(file_get_contents(BOOST_ROOT.'/guidelines/core.blade.php'));
    $skill = (new FrontMatterExtension)->getFrontMatterParser()->parse(file_get_contents(BOOST_SKILL));
    $metadata = $skill->getFrontMatter();

    expect($metadata['name'])->toBe('lexware-office-development')
        ->and($metadata['description'])->toContain('kirchdev/laravel-lexware-office')
        ->and($guideline)->toStartWith('# Laravel Lexware Office')
        ->toContain('kirchdev/laravel-lexware-office', $metadata['name'])
        ->not->toContain('```');
});

it('reads an invoice by ID and keeps the exact gross amount and currency', function () {
    Http::fakeSequence()->push(fixtureBody('invoices-get'));

    expect(runBoostExample('invoice', ['invoiceId' => EXAMPLE_ID]))->toBe([
        'number' => 'RE1019',
        'gross' => '29.85',
        'currency' => 'EUR',
    ]);
    expectCall('GET', 'invoices/'.EXAMPLE_ID);
    Http::assertSentCount(1);
});

it('preserves the original scale and distinguishes an absent total from zero', function (string $amount, ?string $expected) {
    $invoice = str_replace('29.85', $amount, fixtureBody('invoices-get'));
    Http::fakeSequence()->push($invoice);

    expect(runBoostExample('invoice', ['invoiceId' => EXAMPLE_ID])['gross'])->toBe($expected);
})->with([['29.8500', '29.8500'], ['0.00', '0.00'], ['null', null]]);

it('builds a unit price from exact decimal strings without sending a request', function () {
    $price = runBoostExample('price');

    expect($price)->toBeInstanceOf(UnitPrice::class)
        ->and($price->currency)->toBe('EUR')
        ->and($price->netAmount->value)->toBe('19.9900')
        ->and($price->taxRatePercentage->value)->toBe('19');
    Http::assertNothingSent();
});

it('waits for Retry-After and retries the profile read', function (int $status) {
    Sleep::fake();
    Http::fakeSequence('https://api.lexware.io/v1/profile')
        ->push('', $status, ['Retry-After' => '2'])
        ->push(fixtureBody('profile-get'));

    expect(runBoostExample('profile'))->toBe('Testfirma GmbH');
    expectCall('GET', 'profile');
    Http::assertSentCount(2);
    Sleep::assertSequence([Sleep::sleep(2)]);
})->with([429, 503]);

it('omits the optional company name only when rate limited', function () {
    Sleep::fake();
    config(['lexware-office.max_retries' => 1]);
    Http::fakeSequence()->pushStatus(429)->pushStatus(429)->pushStatus(401);

    expect(runBoostExample('profile'))->toBeNull();
    Http::assertSentCount(2);
    expect(fn () => runBoostExample('profile'))->toThrow(Unauthorized::class);
    Http::assertSentCount(3);
});

it('invalidates cached contacts only after signature and organization checks', function (bool $tampered, ?string $allowed, int $status) {
    $organization = fixtureData('webhook-signed')['organizationId'];
    $body = fixtureBody('webhook-signed');
    config(['lexware-office.webhook_organization_id' => $allowed ?? $organization]);
    Cache::put("lexware:{$organization}:contacts", ['old']);
    Cache::put('lexware:other:contacts', ['other']);
    runBoostExample('webhook');

    $this->call('POST', route('lexware-office.webhook'),
        server: ['HTTP_X_LXO_SIGNATURE' => signatureFixture()],
        content: $tampered ? str_replace('2018-', '2019-', $body) : $body,
    )->assertStatus($status);

    expect(Cache::has("lexware:{$organization}:contacts"))->toBe($status !== 204)
        ->and(Cache::get('lexware:other:contacts'))->toBe(['other']);
    Http::assertNothingSent();
})->with([
    'verified contact creation' => [false, null, 204],
    'tampered event date' => [true, null, 401],
    'signed for another organization' => [false, 'other', 403],
]);
