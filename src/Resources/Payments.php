<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use KirchDev\LexwareOffice\Data\Payment;

final readonly class Payments extends Resource
{
    protected const string PATH = 'payments';

    public function get(string $voucherId): Payment
    {
        return $this->http->json('GET', $this->path($voucherId))->record(Payment::class);
    }
}
