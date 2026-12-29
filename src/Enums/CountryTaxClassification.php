<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Enums;

enum CountryTaxClassification: string
{
    case Germany = 'de';
    case IntraCommunity = 'intraCommunity';
    case ThirdPartyCountry = 'thirdPartyCountry';
}
