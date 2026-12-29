<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use Illuminate\Support\LazyCollection;
use KirchDev\LexwareOffice\Data\RecurringTemplate;
use KirchDev\LexwareOffice\Enums\RecurringTemplateSort;
use KirchDev\LexwareOffice\Enums\SortDirection;

final readonly class RecurringTemplates extends PagedResource
{
    protected const string PATH = 'recurring-templates';

    public function get(string $id): RecurringTemplate
    {
        return $this->http->json('GET', $this->path($id))->record(RecurringTemplate::class);
    }

    /** @return LazyCollection<int, RecurringTemplate> */
    public function list(?RecurringTemplateSort $sort = null, SortDirection $direction = SortDirection::Descending, int $size = 25): LazyCollection
    {
        return $this->pages(RecurringTemplate::class, ['sort' => $sort === null ? null : $sort->value.','.$direction->value], $size);
    }
}
