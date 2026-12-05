<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class DownloadedFile
{
    public function __construct(public string $contents, public string $contentType, public string $contentDisposition) {}
}
