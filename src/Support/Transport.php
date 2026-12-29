<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use JsonException;
use KirchDev\LexwareOffice\Data\DownloadedFile;
use KirchDev\LexwareOffice\Data\Record;
use KirchDev\LexwareOffice\Enums\MediaType;
use KirchDev\LexwareOffice\Exceptions\Conflict;
use KirchDev\LexwareOffice\Exceptions\Connection;
use KirchDev\LexwareOffice\Exceptions\LexwareOfficeException;
use KirchDev\LexwareOffice\Exceptions\NotFound;
use KirchDev\LexwareOffice\Exceptions\RateLimited;
use KirchDev\LexwareOffice\Exceptions\Server;
use KirchDev\LexwareOffice\Exceptions\Unauthorized;
use KirchDev\LexwareOffice\Exceptions\Validation;
use stdClass;

final readonly class Transport
{
    private string $baseUrl;

    public function __construct(private RequestPacer $pacer)
    {
        $this->baseUrl = Settings::baseUrl(config('lexware-office.base_url'));
    }

    /** @param array<string, int|string> $query */
    public function json(string $method, string $path, ?Record $body = null, array $query = []): JsonResponse
    {
        return $this->object($this->request($method, $path, $query, body: $body === null ? null : Json::encode($body)));
    }

    /**
     * @template T of Record
     *
     * @param  class-string<T>  $class
     * @return list<T>
     */
    public function list(string $path, string $class): array
    {
        $response = $this->request('GET', $path);
        try {
            $items = Json::list($response->body());
        } catch (JsonException $e) {
            throw new LexwareOfficeException('Expected a JSON array in the successful response.', $response->status(), previous: $e);
        }
        $json = new JsonResponse($response->status(), new stdClass);

        return array_map(static fn ($item) => $json->item($class, $item), $items);
    }

    public function delete(string $path): void
    {
        $this->request('DELETE', $path);
    }

    /** @param array<string, string> $fields */
    public function upload(string $filename, string $contents, string $path = 'files', array $fields = ['type' => 'voucher']): JsonResponse
    {
        if (strpbrk($filename, "\r\n\0") !== false) {
            throw new \InvalidArgumentException('Invalid multipart filename.');
        }
        $boundary = bin2hex(random_bytes(24));
        $filename = basename(str_replace('\\', '/', $filename));
        $mime = match (strtolower(pathinfo($filename, PATHINFO_EXTENSION))) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'xml' => 'application/xml',
            default => 'application/octet-stream',
        };
        $quotedName = addcslashes($filename, '"\\');
        $multipart = "--{$boundary}\r\nContent-Disposition: form-data; name=\"file\"; filename=\"{$quotedName}\"\r\n"
            ."Content-Type: {$mime}\r\n\r\n{$contents}\r\n";
        foreach ($fields as $name => $value) {
            $multipart .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"{$name}\"\r\n\r\n{$value}\r\n";
        }
        $multipart .= "--{$boundary}--\r\n";

        return $this->object($this->request('POST', $path, body: $multipart, contentType: 'multipart/form-data; boundary='.$boundary));
    }

    public function download(string $path, MediaType $accept): DownloadedFile
    {
        $response = $this->request('GET', $path, accept: $accept->value);

        return new DownloadedFile($response->body(), $response->header('Content-Type'), $response->header('Content-Disposition'));
    }

    private function object(Response $response): JsonResponse
    {
        try {
            return new JsonResponse($response->status(), Json::object($response->body()));
        } catch (JsonException $e) {
            throw new LexwareOfficeException('Expected a JSON object in the successful response.', $response->status(), previous: $e);
        }
    }

    /**
     * @param  array<string, int|string>  $query
     */
    private function request(string $method, string $path, array $query = [], ?string $body = null, string $contentType = 'application/json', string $accept = 'application/json'): Response
    {
        $token = config('lexware-office.api_key');
        if (! is_string($token) || trim($token) === '') {
            throw new Unauthorized('Configure LEXWARE_OFFICE_API_KEY.');
        }
        $url = $this->baseUrl.$path;
        $timeout = Settings::integer('timeout', config('lexware-office.timeout'), 30, 1);
        $retries = Settings::integer('max_retries', config('lexware-office.max_retries'), 3);
        $delay = Settings::integer('retry_delay_ms', config('lexware-office.retry_delay_ms'), 500);
        $retryWrites = Settings::flag('retry_writes', config('lexware-office.retry_writes'));
        $pacingKey = 'lexware-office:rate:'.hash('sha256', $token);
        for ($attempt = 0; ; $attempt++) {
            $this->pacer->acquire($pacingKey, $timeout);
            $http = Http::withToken($token)->accept($accept)->withoutRedirecting()
                ->timeout($timeout)->withQueryParameters($query);
            if ($body !== null) {
                $http->withBody($body, $contentType);
            }
            try {
                $response = $http->send($method, $url);
            } catch (ConnectionException $e) {
                throw new Connection('Unable to reach Lexware Office.', previous: $e);
            }
            if ($response->successful()) {
                return $response;
            }
            $retryable = $response->status() === 429 || ($response->serverError() && ($method === 'GET' || $retryWrites));
            if (! $retryable || $attempt >= $retries) {
                throw $this->failure($response);
            }
            $backoff = min(30000, min(30000, $delay) * 2 ** min($attempt, 20));
            $retryAfter = RetryAfter::milliseconds($response->header('Retry-After'), now()->getTimestamp());
            Sleep::for(max($backoff, $retryAfter))->milliseconds();
        }
    }

    private function failure(Response $response): LexwareOfficeException
    {
        try {
            $error = Json::object($response->body());
        } catch (JsonException) {
            $error = new stdClass;
        }
        $message = is_string($error->message ?? null) ? $error->message : 'Lexware Office HTTP '.$response->status();
        $class = match ($response->status()) {
            400, 406, 422 => Validation::class,
            401, 403 => Unauthorized::class,
            404 => NotFound::class,
            409 => Conflict::class,
            429 => RateLimited::class,
            default => $response->serverError() ? Server::class : LexwareOfficeException::class,
        };

        return new $class($message, $response->status(), $error);
    }
}
