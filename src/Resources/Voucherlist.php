<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use Illuminate\Support\LazyCollection;
use InvalidArgumentException;
use KirchDev\LexwareOffice\Data\VoucherlistEntry;
use KirchDev\LexwareOffice\Enums\SortDirection;
use KirchDev\LexwareOffice\Enums\VoucherlistSort;
use KirchDev\LexwareOffice\Enums\VoucherStatus;
use KirchDev\LexwareOffice\Enums\VoucherType;

final readonly class Voucherlist extends PagedResource
{
    protected const string PATH = 'voucherlist';

    /**
     * An empty type or status list matches every value. Dates use yyyy-MM-dd and include the whole day.
     *
     * @param  list<VoucherType>  $types
     * @param  list<VoucherStatus>  $statuses
     * @return LazyCollection<int, VoucherlistEntry>
     */
    public function list(
        array $types = [],
        array $statuses = [],
        ?bool $archived = null,
        ?string $contactId = null,
        ?string $voucherDateFrom = null,
        ?string $voucherDateTo = null,
        ?string $createdDateFrom = null,
        ?string $createdDateTo = null,
        ?string $updatedDateFrom = null,
        ?string $updatedDateTo = null,
        ?string $voucherNumber = null,
        ?VoucherlistSort $sort = null,
        SortDirection $direction = SortDirection::Descending,
        int $size = 25,
    ): LazyCollection {
        if (count($statuses) > 1 && in_array(VoucherStatus::Overdue, $statuses, true)) {
            throw new InvalidArgumentException('Lexware does not combine the overdue status with other statuses.');
        }

        return $this->pages(VoucherlistEntry::class, [
            'voucherType' => implode(',', array_column($types, 'value')) ?: 'any',
            'voucherStatus' => implode(',', array_column($statuses, 'value')) ?: 'any',
            'archived' => self::flag($archived),
            'contactId' => $contactId === null ? null : self::uuid($contactId),
            'voucherDateFrom' => $voucherDateFrom,
            'voucherDateTo' => $voucherDateTo,
            'createdDateFrom' => $createdDateFrom,
            'createdDateTo' => $createdDateTo,
            'updatedDateFrom' => $updatedDateFrom,
            'updatedDateTo' => $updatedDateTo,
            'voucherNumber' => self::searchText($voucherNumber),
            'sort' => $sort === null ? null : $sort->value.','.$direction->value,
        ], $size);
    }
}
