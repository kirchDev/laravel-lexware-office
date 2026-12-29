<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Enums\DistanceSalesPrinciple;
use KirchDev\LexwareOffice\Enums\TaxType;
use KirchDev\LexwareOffice\Support\ListOf;

final readonly class Profile extends Record
{
    /**
     * @param  list<string>|null  $businessFeatures
     */
    public function __construct(
        public string $organizationId,
        public string $companyName,
        public ProfileCreated $created,
        public string $connectionId,
        public TaxType $taxType,
        public bool $smallBusiness,
        #[ListOf('string')] public ?array $businessFeatures = null,
        public ?DistanceSalesPrinciple $distanceSalesPrinciple = null,
    ) {}
}
