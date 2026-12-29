<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use KirchDev\LexwareOffice\Data\ActionResult;
use KirchDev\LexwareOffice\Data\Quotation;

final readonly class Quotations extends SalesVouchers
{
    use RendersDocuments;

    protected const string PATH = 'quotations';

    public function get(string $id): Quotation
    {
        return $this->http->json('GET', $this->path($id))->record(Quotation::class);
    }

    public function create(Quotation $data, bool $finalize = false): ActionResult
    {
        return $this->createVoucher($data, $finalize);
    }
}
