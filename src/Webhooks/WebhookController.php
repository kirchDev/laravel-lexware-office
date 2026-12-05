<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Webhooks;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;
use JsonException;
use KirchDev\LexwareOffice\Data\WebhookPayload;
use KirchDev\LexwareOffice\Enums\EventType;
use KirchDev\LexwareOffice\Events\WebhookReceived;
use KirchDev\LexwareOffice\Support\Settings;
use OpenSSLAsymmetricKey;
use stdClass;

final readonly class WebhookController
{
    public function __invoke(Request $request, Dispatcher $events): Response
    {
        $body = $request->getContent();
        $headers = $request->headers->all('X-Lxo-Signature');
        $header = $headers[0] ?? '';
        $signature = base64_decode($header, true);
        abort_unless(count($headers) === 1 && $signature !== false && $signature !== '' && base64_encode($signature) === $header, 401);

        $key = $this->publicKey();
        // Keep member order, escapes and spaces inside strings exactly as received.
        $compact = preg_replace('~"(?:[^"\\\\]++|\\\\.)*+"(*SKIP)(*F)|[ \t\r\n]++~', '', $body);
        // PHP 8.4 uses PKCS#1 v1.5 for RSA. PHP 8.5 also exposes the padding argument.
        abort_if($compact === null, 401);
        $verified = PHP_VERSION_ID >= 80500
            ? openssl_verify($compact, $signature, $key, OPENSSL_ALGO_SHA512, OPENSSL_PKCS1_PADDING)
            : openssl_verify($compact, $signature, $key, OPENSSL_ALGO_SHA512);
        abort_unless($verified === 1, 401);

        try {
            $object = json_decode($body, flags: JSON_THROW_ON_ERROR);
            abort_unless($object instanceof stdClass, 400);
            $payload = WebhookPayload::fromObject($object);
        } catch (JsonException) {
            abort(400);
        }
        $organization = Settings::optional(config('lexware-office.webhook_organization_id'));
        abort_if($organization !== null && $organization !== $payload->organizationId, 403);

        $events->dispatch(new WebhookReceived($payload));
        $type = EventType::tryFrom($payload->eventType);
        if ($type !== null) {
            /** @var class-string<WebhookReceived> $class */
            $class = 'KirchDev\\LexwareOffice\\Events\\'.$type->name;
            $events->dispatch(new $class($payload));
        }

        return response()->noContent();
    }

    private function publicKey(): OpenSSLAsymmetricKey
    {
        $path = Settings::optional(config('lexware-office.webhook_public_key_path')) ?? __DIR__.'/../../resources/webhook-public.pem';
        $pem = is_file($path) && is_readable($path) ? file_get_contents($path) : false;
        if ($pem !== false && preg_match('/\A-----BEGIN (RSA )?PUBLIC KEY-----/', ltrim($pem))) {
            $key = openssl_pkey_get_public($pem);
            if ($key !== false && (openssl_pkey_get_details($key)['type'] ?? null) === OPENSSL_KEYTYPE_RSA) {
                return $key;
            }
        }
        throw new InvalidArgumentException('Webhook verification requires a readable RSA public key.');
    }

    public function probe(): Response
    {
        return response()->noContent();
    }
}
