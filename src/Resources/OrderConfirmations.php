<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use KirchDev\LexwareOffice\Data\ActionResult;
use KirchDev\LexwareOffice\Data\OrderConfirmation;

final readonly class OrderConfirmations extends SalesVouchers
{
    protected const string PATH = 'order-confirmations';

    public function get(string $id): OrderConfirmation
    {
        return $this->http->json('GET', $this->path($id))->record(OrderConfirmation::class);
    }

    public function create(OrderConfirmation $data, bool $finalize = false, ?string $precedingSalesVoucherId = null): ActionResult
    {
        return $this->createVoucher($data, $finalize, $precedingSalesVoucherId);
    }
}
