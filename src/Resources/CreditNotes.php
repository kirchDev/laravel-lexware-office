<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use KirchDev\LexwareOffice\Data\ActionResult;
use KirchDev\LexwareOffice\Data\CreditNote;

final readonly class CreditNotes extends SalesVouchers
{
    use RendersDocuments;

    protected const string PATH = 'credit-notes';

    public function get(string $id): CreditNote
    {
        return $this->http->json('GET', $this->path($id))->record(CreditNote::class);
    }

    public function create(CreditNote $data, bool $finalize = false, ?string $precedingSalesVoucherId = null): ActionResult
    {
        return $this->createVoucher($data, $finalize, $precedingSalesVoucherId);
    }
}
