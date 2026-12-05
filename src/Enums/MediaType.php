<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Enums;

enum MediaType: string
{
    case Any = '*/*';
    case Pdf = 'application/pdf';
    case Xml = 'application/xml';
    case Jpeg = 'image/jpeg';
    case Png = 'image/png';
}
