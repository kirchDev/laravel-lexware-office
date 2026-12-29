<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use Illuminate\Support\LazyCollection;
use InvalidArgumentException;
use KirchDev\LexwareOffice\Data\Record;
use KirchDev\LexwareOffice\Exceptions\LexwareOfficeException;

abstract readonly class PagedResource extends Resource
{
    protected static function flag(?bool $value): ?string
    {
        return $value === null ? null : ($value ? 'true' : 'false');
    }

    /** Lexware matches these filters against HTML-encoded text. Existing entities stay as they are. */
    protected static function searchText(?string $value): ?string
    {
        return $value === null ? null : preg_replace(['/&(?!(?:amp|lt|gt);)/', '/</', '/>/'], ['&amp;', '&lt;', '&gt;'], $value);
    }

    /**
     * @template T of Record
     *
     * @param  class-string<T>  $type
     * @param  array<string,string|int|null>  $filters
     * @return LazyCollection<int,T>
     */
    protected function pages(string $type, array $filters, int $size): LazyCollection
    {
        if ($size < 1 || $size > 250) {
            throw new InvalidArgumentException('Page size must be between 1 and 250.');
        }
        $filters = array_filter($filters, static fn ($value) => $value !== null);

        return new LazyCollection(function () use ($filters, $type, $size) {
            for ($page = 0; ; $page++) {
                $response = $this->http->json('GET', static::PATH, query: $filters + ['page' => $page, 'size' => $size]);
                $data = $response->body;
                if (($data->number ?? null) !== $page || ! is_bool($data->last ?? null) || ! is_array($data->content ?? null) || (! $data->last && $data->content === [])) {
                    throw new LexwareOfficeException('Invalid page number, last flag or content.', $response->status);
                }
                foreach ($data->content as $item) {
                    yield $response->item($type, $item);
                }
                if ($data->last) {
                    return;
                }
            }
        });
    }
}
