<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use KirchDev\LexwareOffice\Data\ActionResult;
use KirchDev\LexwareOffice\Data\DeliveryNote;

final readonly class DeliveryNotes extends SalesVouchers
{
    protected const string PATH = 'delivery-notes';

    public function get(string $id): DeliveryNote
    {
        return $this->http->json('GET', $this->path($id))->record(DeliveryNote::class);
    }

    public function create(DeliveryNote $data, bool $finalize = false, ?string $precedingSalesVoucherId = null): ActionResult
    {
        return $this->createVoucher($data, $finalize, $precedingSalesVoucherId);
    }
}
