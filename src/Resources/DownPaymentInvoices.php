<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use KirchDev\LexwareOffice\Data\DownloadedFile;
use KirchDev\LexwareOffice\Data\DownPaymentInvoice;
use KirchDev\LexwareOffice\Enums\MediaType;

final readonly class DownPaymentInvoices extends Resource
{
    protected const string PATH = 'down-payment-invoices';

    public function get(string $id): DownPaymentInvoice
    {
        return $this->http->json('GET', $this->path($id))->record(DownPaymentInvoice::class);
    }

    public function download(string $id, MediaType $accept = MediaType::Any): DownloadedFile
    {
        return $this->http->download($this->path($id).'/file', $accept);
    }
}
