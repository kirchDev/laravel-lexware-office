<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use InvalidArgumentException;
use KirchDev\LexwareOffice\Data\ActionResult;
use KirchDev\LexwareOffice\Data\CreditNote;
use KirchDev\LexwareOffice\Data\DeliveryNote;
use KirchDev\LexwareOffice\Data\DownloadedFile;
use KirchDev\LexwareOffice\Data\Dunning;
use KirchDev\LexwareOffice\Data\Invoice;
use KirchDev\LexwareOffice\Data\OrderConfirmation;
use KirchDev\LexwareOffice\Data\Quotation;
use KirchDev\LexwareOffice\Enums\MediaType;

abstract readonly class SalesVouchers extends Resource
{
    protected function createVoucher(CreditNote|DeliveryNote|Dunning|Invoice|OrderConfirmation|Quotation $data, bool $finalize, ?string $precedingId = null): ActionResult
    {
        if (! $data instanceof Quotation) {
            foreach ($data->lineItems as $item) {
                if ($item->subItems !== null || $item->optional !== null || $item->alternative !== null) {
                    throw new InvalidArgumentException('subItems, optional and alternative require a quotation.');
                }
                if (($data instanceof CreditNote || $data instanceof DeliveryNote) && $item->discountPercentage !== null) {
                    throw new InvalidArgumentException('Credit notes and delivery notes do not support line-item discounts.');
                }
            }
        }
        $query = $finalize ? ['finalize' => 'true'] : [];
        if ($precedingId !== null && $precedingId !== '') {
            $query['precedingSalesVoucherId'] = self::uuid($precedingId);
        }

        return $this->http->json('POST', static::PATH, $data, $query)->record(ActionResult::class);
    }

    public function download(string $id, MediaType $accept = MediaType::Any): DownloadedFile
    {
        return $this->http->download($this->path($id).'/file', $accept);
    }
}
