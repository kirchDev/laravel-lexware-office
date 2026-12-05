<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use Illuminate\Support\LazyCollection;
use InvalidArgumentException;
use KirchDev\LexwareOffice\Data\ActionResult;
use KirchDev\LexwareOffice\Data\Article;
use KirchDev\LexwareOffice\Enums\ArticleType;

final readonly class Articles extends PagedResource
{
    protected const string PATH = 'articles';

    public function get(string $id): Article
    {
        return $this->http->json('GET', $this->path($id))->record(Article::class);
    }

    /** @return LazyCollection<int, Article> */
    public function list(?string $articleNumber = null, ?string $gtin = null, ?ArticleType $type = null, int $size = 25): LazyCollection
    {
        return $this->pages(Article::class, ['articleNumber' => $articleNumber, 'gtin' => $gtin, 'type' => $type?->value], $size);
    }

    public function create(Article $data): ActionResult
    {
        if (($data->version ?? 0) !== 0) {
            throw new InvalidArgumentException('A new article starts at version 0.');
        }

        return $this->http->json('POST', self::PATH, $data)->record(ActionResult::class);
    }

    public function update(string $id, Article $data): ActionResult
    {
        if ($data->version === null || $data->version < 0) {
            throw new InvalidArgumentException('Supply the version from the latest read.');
        }

        return $this->http->json('PUT', $this->path($id), $data)->record(ActionResult::class);
    }

    public function delete(string $id): void
    {
        $this->http->delete($this->path($id));
    }
}
