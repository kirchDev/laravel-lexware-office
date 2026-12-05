<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Enums;

enum ElectronicDocumentProfile: string
{
    case None = 'NONE';
    case En16931 = 'EN16931';
    case XRechnung = 'XRechnung';
}
