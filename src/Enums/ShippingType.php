<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Enums;

enum ShippingType: string
{
    case Service = 'service';
    case ServicePeriod = 'serviceperiod';
    case Delivery = 'delivery';
    case DeliveryPeriod = 'deliveryperiod';
    case None = 'none';
}
