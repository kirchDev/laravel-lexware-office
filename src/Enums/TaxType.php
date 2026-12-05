<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Enums;

enum TaxType: string
{
    case Net = 'net';
    case Gross = 'gross';
    case VatFree = 'vatfree';
    case IntraCommunitySupply = 'intraCommunitySupply';
    case ConstructionService13b = 'constructionService13b';
    case ExternalService13b = 'externalService13b';
    case ThirdPartyCountryService = 'thirdPartyCountryService';
    case ThirdPartyCountryDelivery = 'thirdPartyCountryDelivery';
    case PhotovoltaicEquipment = 'photovoltaicEquipment';
}
