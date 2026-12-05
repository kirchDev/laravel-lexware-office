<?php

declare(strict_types=1);

use Illuminate\Cache\ArrayStore;
use Illuminate\Contracts\Cache\Store;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use KirchDev\LexwareOffice\Client;
use KirchDev\LexwareOffice\Data\Article;
use KirchDev\LexwareOffice\Data\Decimal;
use KirchDev\LexwareOffice\Exceptions\Conflict;
use KirchDev\LexwareOffice\Exceptions\Connection;
use KirchDev\LexwareOffice\Exceptions\LexwareOfficeException;
use KirchDev\LexwareOffice\Exceptions\NotFound;
use KirchDev\LexwareOffice\Exceptions\RateLimited;
use KirchDev\LexwareOffice\Exceptions\Server;
use KirchDev\LexwareOffice\Exceptions\Unauthorized;
use KirchDev\LexwareOffice\Exceptions\Validation;
use KirchDev\LexwareOffice\Facades\LexwareOffice;

it('maps HTTP failures and preserves both validation formats', function ($status, $class, $fixture) {
    config(['lexware-office.max_retries' => 0]);
    $body = $fixture ? fixtureBody($fixture) : 'unavailable';
    Http::fakeSequence()->push($body, $status);
    expect(fn () => LexwareOffice::articles()->get(EXAMPLE_ID))->toThrow(function (LexwareOfficeException $e) use ($class, $status, $fixture) {
        expect(get_class($e))->toBe($class)->and($e->status)->toBe($status);
        if ($e instanceof Validation) {
            $data = json_decode(fixtureBody($fixture));
            expect($e->issues())->toEqual($data->IssueList ?? $data->details);
        }
    });
})->with([[400, Validation::class, 'error-codes-legacy-error-response'], [406, Validation::class, 'error-codes-regular-error-response'],
    [401, Unauthorized::class, null], [403, Unauthorized::class, null], [404, NotFound::class, null], [409, Conflict::class, null],
    [429, RateLimited::class, null], [503, Server::class, null], [402, LexwareOfficeException::class, null]]);

it('retries 429 and server errors with exponential backoff and either Retry-After format', function () {
    $this->travelTo(Carbon::parse('2030-01-01T00:00:00Z'));
    Sleep::fake(syncWithCarbon: true);
    Http::fakeSequence()->push('', 429, ['Retry-After' => '2'])->push('', 500)
        ->push('', 503, ['Retry-After' => 'Tue, 01 Jan 2030 00:00:08 GMT'])->push(fixtureBody('contacts-get'));
    expect(LexwareOffice::contacts()->get(EXAMPLE_ID)->id)->toBe(EXAMPLE_ID);
    Sleep::assertSequence([Sleep::sleep(2), Sleep::sleep(1), Sleep::sleep(5)]);
    Http::assertSentCount(4);
});

it('stops at the attempt budget', function () {
    Sleep::fake();
    config(['lexware-office.max_retries' => 1]);
    Http::fakeSequence()->push('', 429)->push('', 429);
    expect(fn () => LexwareOffice::contacts()->get(EXAMPLE_ID))->toThrow(RateLimited::class);
    Http::assertSentCount(2);
});

it('shares integer windows between clients and counts every upload attempt', function () {
    $start = Carbon::parse('2030-01-01T00:00:00.990Z');
    $this->travelTo($start);
    Sleep::fake(syncWithCarbon: true);
    config(['lexware-office.cache_store' => 'array', 'lexware-office.requests_per_second' => 2,
        'lexware-office.retry_delay_ms' => 0]);
    $seconds = [];
    $uploads = 0;
    Http::fake(function (Request $request) use (&$seconds, &$uploads) {
        $seconds[] = now()->timestamp;
        if ($request->method() === 'POST') {
            return ++$uploads === 1 ? Http::response('', 429) : Http::response(fixtureBody('files-upload'), 202);
        }

        return Http::response(fixtureBody('contacts-get'));
    });
    $first = app(Client::class);
    $this->app->forgetInstance(Client::class);
    $second = app(Client::class);
    $prefix = 'lexware-office:rate:'.hash('sha256', 'fixture-token').':';
    $first->contacts()->get(EXAMPLE_ID);
    expect(Cache::store('array')->get($prefix.$start->timestamp))->toBe(1);
    $second->files()->upload('sample.pdf', 'pdf');
    expect(Cache::store('array')->get($prefix.$start->timestamp))->toBe(3)
        ->and(Cache::store('array')->get($prefix.($start->timestamp + 1)))->toBe(1)
        ->and(now()->microsecond)->toBeBetween(0, 50_000);
    $first->contacts()->get(EXAMPLE_ID);
    $second->contacts()->get(EXAMPLE_ID);
    expect($seconds)->toBe([$start->timestamp, $start->timestamp, $start->timestamp + 1, $start->timestamp + 1, $start->timestamp + 2]);
    Http::assertSentCount(5);
});

it('abandons a delayed add before touching the expired window', function (bool $exhaustDeadline) {
    $start = Carbon::parse('2030-01-01T00:00:00Z');
    $this->travelTo($start);
    $delay = function () use ($exhaustDeadline) {
        $this->travel(2200)->milliseconds();
        if ($exhaustDeadline) {
            usleep(1_010_000); // The pacing deadline uses the real monotonic clock.
        }
    };
    $store = new class($delay) extends ArrayStore
    {
        public array $operations = [];

        public function __construct(private ?Closure $delay)
        {
            parent::__construct();
        }

        public function add($key, $value, $seconds): bool
        {
            $this->operations[] = ['add', $key];
            $added = $this->get($key) === null && $this->put($key, $value, $seconds);
            if ($this->delay) {
                ($this->delay)();
                $this->delay = null;
            }

            return $added;
        }

        public function put($key, $value, $seconds): bool
        {
            $this->operations[] = ['put', $key, $value, $seconds];

            return parent::put($key, $value, $seconds);
        }
    };
    Cache::extend('delayed', fn () => Cache::repository($store));
    config(['cache.stores.delayed' => ['driver' => 'delayed'], 'lexware-office.cache_store' => 'delayed',
        'lexware-office.requests_per_second' => 1, 'lexware-office.timeout' => $exhaustDeadline ? 1 : 10]);
    Http::fakeSequence()->push(fixtureBody('contacts-get'));
    $prefix = 'lexware-office:rate:'.hash('sha256', 'fixture-token').':';
    $oldKey = $prefix.$start->timestamp;
    $newKey = $prefix.($start->timestamp + 2);
    if ($exhaustDeadline) {
        expect(fn () => LexwareOffice::contacts()->get(EXAMPLE_ID))->toThrow(RateLimited::class);
        Http::assertNothingSent();
        expect($store->operations)->toBe([['add', $oldKey], ['put', $oldKey, 0, 2]]);
    } else {
        LexwareOffice::contacts()->get(EXAMPLE_ID);
        Http::assertSentCount(1);
        expect($store->operations)->toBe([['add', $oldKey], ['put', $oldKey, 0, 2], ['add', $newKey], ['put', $newKey, 0, 2], ['put', $newKey, 1, 2]])
            ->and($store->get($newKey))->toBe(1);
    }
    expect($store->get($oldKey))->toBeNull();
    $this->travel(2100)->milliseconds();
    expect($store->get($newKey))->toBeNull();
})->with([false, true]);

it('retries a counter that disappears before increment in the same second', function () {
    $this->travelTo(Carbon::parse('2030-01-01T00:00:00Z'));
    $store = Mockery::mock(Store::class);
    $key = 'lexware-office:rate:'.hash('sha256', 'fixture-token').':'.now()->timestamp;
    $store->shouldReceive('get')->with($key)->twice()->andReturnNull();
    $store->shouldReceive('put')->with($key, 0, 2)->twice()->andReturnTrue();
    $store->shouldReceive('increment')->with($key)->twice()->andReturn(false, 1);
    $store->shouldReceive('touch')->with($key, 2)->once()->andReturnTrue();
    Cache::extend('expiring', fn () => Cache::repository($store));
    config(['cache.stores.expiring' => ['driver' => 'expiring'], 'lexware-office.cache_store' => 'expiring',
        'lexware-office.requests_per_second' => 1]);
    Http::fakeSequence()->push(fixtureBody('contacts-get'));
    LexwareOffice::contacts()->get(EXAMPLE_ID);
    Http::assertSentCount(1);
});

it('bounds a saturated window wait by the timeout and sends zero HTTP requests', function () {
    $this->travelTo(Carbon::parse('2030-01-01T00:00:00Z'));
    Sleep::fake(syncWithCarbon: true);
    $start = now()->toImmutable();
    config(['lexware-office.timeout' => 1, 'lexware-office.requests_per_second' => 1]);
    Cache::add('lexware-office:rate:'.hash('sha256', 'fixture-token').':'.$start->timestamp, 1, 2);
    Http::fake();
    expect(fn () => LexwareOffice::contacts()->get(EXAMPLE_ID))
        ->toThrow(fn (RateLimited $e) => expect($e->status)->toBeNull());
    expect($start->diffInMicroseconds(now()))->toBeGreaterThan(0)->toBeLessThanOrEqual(1_000_000);
    Http::assertNothingSent();
});

it('skips cache resolution when pacing is disabled', function () {
    config(['lexware-office.cache_store' => 'unconfigured', 'lexware-office.requests_per_second' => 0]);
    Http::fakeSequence()->push(fixtureBody('contacts-get'));
    LexwareOffice::contacts()->get(EXAMPLE_ID);
    Http::assertSentCount(1);
});

it('replays identical multipart bytes and the basename and media type after a 429', function ($name, $basename, $mime) {
    Sleep::fake();
    Http::fakeSequence()->push('', 429)->push(fixtureBody('files-upload'), 202);
    LexwareOffice::files()->upload($name, "binary\x00");
    [$first, $second] = Http::recorded()->pluck(0)->all();
    expect($first->body())->toBe($second->body())->toContain("filename=\"{$basename}\"\r\nContent-Type: {$mime}\r\n\r\nbinary\x00")
        ->and($first->header('Content-Type'))->toBe($second->header('Content-Type'));
    Http::assertSentCount(2);
})->with([
    ['/private/docs/receipt.PDF', 'receipt.PDF', 'application/pdf'],
    ['C:\\private\\scan.JpG', 'scan.JpG', 'image/jpeg'],
    ['scan.jpeg', 'scan.jpeg', 'image/jpeg'],
    ['scan.png', 'scan.png', 'image/png'],
    ['invoice.xml', 'invoice.xml', 'application/xml'],
    ['unknown.file', 'unknown.file', 'application/octet-stream'],
    ['unknown', 'unknown', 'application/octet-stream'],
]);

it('requires explicit consent to replay a write after an ambiguous server error', function () {
    Sleep::fake();
    $data = Article::fromJson(fixtureBody('articles-create-request'));
    Http::fakeSequence()->push('', 504)->push('', 503)->push(fixtureBody('articles-create-response'), 201);
    expect(fn () => LexwareOffice::articles()->create($data))->toThrow(Server::class);
    Http::assertSentCount(1);
    config(['lexware-office.retry_writes' => true]);
    expect(LexwareOffice::articles()->create($data)->version)->toBe(0);
    Http::assertSentCount(3);
});

it('returns a connection exception without replaying the operation', function () {
    Http::fake(['*' => Http::failedConnection()]);
    expect(fn () => LexwareOffice::articles()->get(EXAMPLE_ID))->toThrow(Connection::class);
});

it('can change the gateway and rejects a missing key before sending', function () {
    Http::fakeSequence()->push(fixtureBody('contacts-get'));
    config(['lexware-office.base_url' => 'https://example.test/gateway/', 'lexware-office.api_key' => null]);
    expect(fn () => LexwareOffice::contacts()->get(EXAMPLE_ID))->toThrow(Unauthorized::class);
    Http::assertNothingSent();
    config(['lexware-office.api_key' => 'test']);
    LexwareOffice::contacts()->get(EXAMPLE_ID);
    expect(Http::recorded()->first()[0]->url())->toBe('https://example.test/gateway/v1/contacts/'.EXAMPLE_ID);
});

it('preserves long decimals, exponent notation, scale and numeric-looking text', function () {
    $price = '123456789012345678.123456789012345678';
    $body = str_replace(['61.90', '"Internal note"'], [$price, '"3e-80 = \\"61.90\\""'], fixtureBody('articles-update-request'));
    $body = str_replace('73.66', '7.3660e+1', $body);
    $article = Article::fromJson($body);
    expect((string) $article->price->netPrice)->toBe($price)->and((string) $article->price->grossPrice)->toBe('7.3660e+1');
    Http::fakeSequence()->push(fixtureBody('articles-update-response'));
    LexwareOffice::articles()->update(EXAMPLE_ID, $article);
    $posted = Http::recorded()->first()[0]->body();
    expect($posted)->toContain('"netPrice":'.$price.',', '"grossPrice":7.3660e+1', '"note":"3e-80 = \\"61.90\\""');
    expect(fn () => new Decimal('2,"version":99'))->toThrow(InvalidArgumentException::class);
});

it('rejects invalid page sizes, stale page metadata and malformed success responses', function () {
    expect(fn () => LexwareOffice::contacts()->list(size: 251))->toThrow(InvalidArgumentException::class);
    Http::fakeSequence()->push(['number' => 1, 'last' => false, 'content' => []])->push('not json')->push(['id' => 123]);
    expect(fn () => LexwareOffice::contacts()->list()->all())->toThrow(LexwareOfficeException::class);
    expect(fn () => LexwareOffice::contacts()->get(EXAMPLE_ID))->toThrow(LexwareOfficeException::class);
    expect(fn () => LexwareOffice::articles()->get(EXAMPLE_ID))->toThrow(LexwareOfficeException::class);
});

it('refuses updates without version and creation with a stale revision', function () {
    expect(fn () => LexwareOffice::articles()->update(EXAMPLE_ID, Article::fromJson(fixtureBody('articles-create-request'))))->toThrow(InvalidArgumentException::class);
    expect(fn () => LexwareOffice::articles()->create(Article::fromJson(fixtureBody('articles-update-request'))))->toThrow(InvalidArgumentException::class);
    Http::assertNothingSent();
});
