<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use Illuminate\Support\LazyCollection;
use InvalidArgumentException;
use KirchDev\LexwareOffice\Data\ActionResult;
use KirchDev\LexwareOffice\Data\Contact;

final readonly class Contacts extends PagedResource
{
    protected const string PATH = 'contacts';

    public function get(string $id): Contact
    {
        return $this->http->json('GET', $this->path($id))->record(Contact::class);
    }

    /** @return LazyCollection<int, Contact> */
    public function list(?string $name = null, ?string $email = null, ?int $number = null, ?bool $customer = null, ?bool $vendor = null, int $size = 25): LazyCollection
    {
        return $this->pages(Contact::class, ['name' => $name, 'email' => $email, 'number' => $number, 'customer' => $customer === null ? null : ($customer ? 'true' : 'false'), 'vendor' => $vendor === null ? null : ($vendor ? 'true' : 'false')], $size);
    }

    public function create(Contact $data): ActionResult
    {
        if ($data->version !== 0) {
            throw new InvalidArgumentException('A new contact starts at version 0.');
        }

        return $this->http->json('POST', self::PATH, $data)->record(ActionResult::class);
    }

    public function update(string $id, Contact $data): ActionResult
    {
        if ($data->version < 0) {
            throw new InvalidArgumentException('Supply the version from the latest read.');
        }

        return $this->http->json('PUT', $this->path($id), $data)->record(ActionResult::class);
    }
}
