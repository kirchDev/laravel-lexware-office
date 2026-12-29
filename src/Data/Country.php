<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Enums\CountryTaxClassification;

final readonly class Country extends Record
{
    public function __construct(
        public string $countryCode,
        public string $countryNameEN,
        public string $countryNameDE,
        public CountryTaxClassification $taxClassification,
    ) {}
}
