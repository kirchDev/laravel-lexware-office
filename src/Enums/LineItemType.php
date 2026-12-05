<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Enums;

enum LineItemType: string
{
    case Service = 'service';
    case Material = 'material';
    case Custom = 'custom';
    case Text = 'text';
}
