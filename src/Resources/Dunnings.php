<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use KirchDev\LexwareOffice\Data\ActionResult;
use KirchDev\LexwareOffice\Data\Dunning;

final readonly class Dunnings extends SalesVouchers
{
    protected const string PATH = 'dunnings';

    public function get(string $id): Dunning
    {
        return $this->http->json('GET', $this->path($id))->record(Dunning::class);
    }

    /** Lexware requires the preceding invoice and keeps every dunning a draft. */
    public function create(Dunning $data, string $precedingSalesVoucherId): ActionResult
    {
        return $this->createVoucher($data, false, self::uuid($precedingSalesVoucherId));
    }
}
