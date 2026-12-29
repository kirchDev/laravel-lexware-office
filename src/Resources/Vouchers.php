<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use InvalidArgumentException;
use KirchDev\LexwareOffice\Data\ActionResult;
use KirchDev\LexwareOffice\Data\Voucher;
use KirchDev\LexwareOffice\Data\VoucherFile;

final readonly class Vouchers extends Resource
{
    protected const string PATH = 'vouchers';

    public function get(string $id): Voucher
    {
        return $this->http->json('GET', $this->path($id))->record(Voucher::class);
    }

    public function create(Voucher $data): ActionResult
    {
        if ($data->version !== null) {
            throw new InvalidArgumentException('A new voucher has no version.');
        }

        return $this->http->json('POST', self::PATH, $data)->record(ActionResult::class);
    }

    public function update(string $id, Voucher $data): ActionResult
    {
        if ($data->version === null || $data->version < 0) {
            throw new InvalidArgumentException('Supply the version from the latest read.');
        }
        if ($data->files === null) {
            throw new InvalidArgumentException('Supply the file IDs from the latest read. Lexware permanently deletes files missing from an update.');
        }

        return $this->http->json('PUT', $this->path($id), $data)->record(ActionResult::class);
    }

    public function uploadFile(string $id, string $filename, string $contents): VoucherFile
    {
        return $this->http->upload($filename, $contents, $this->path($id).'/files', [])->record(VoucherFile::class);
    }
}
