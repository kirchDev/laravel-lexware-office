<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use KirchDev\LexwareOffice\Data\DownloadedFile;
use KirchDev\LexwareOffice\Data\UploadResult;
use KirchDev\LexwareOffice\Enums\MediaType;

final readonly class Files extends Resource
{
    protected const string PATH = 'files';

    public function upload(string $filename, string $contents): UploadResult
    {
        return $this->http->upload($filename, $contents)->record(UploadResult::class);
    }

    public function download(string $id, MediaType $accept = MediaType::Any): DownloadedFile
    {
        return $this->http->download($this->path($id), $accept);
    }
}
