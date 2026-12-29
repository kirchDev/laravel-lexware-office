<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use KirchDev\LexwareOffice\Data\ActionResult;
use KirchDev\LexwareOffice\Data\Invoice;

final readonly class Invoices extends SalesVouchers
{
    use RendersDocuments;

    protected const string PATH = 'invoices';

    public function get(string $id): Invoice
    {
        return $this->http->json('GET', $this->path($id))->record(Invoice::class);
    }

    public function create(Invoice $data, bool $finalize = false, ?string $precedingSalesVoucherId = null): ActionResult
    {
        return $this->createVoucher($data, $finalize, $precedingSalesVoucherId);
    }
}
