<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use KirchDev\LexwareOffice\Data\ActionResult;
use KirchDev\LexwareOffice\Data\EventSubscription;
use KirchDev\LexwareOffice\Data\SubscriptionInput;
use KirchDev\LexwareOffice\Exceptions\LexwareOfficeException;
use KirchDev\LexwareOffice\Exceptions\SubscriptionReplacementFailed;
use Throwable;

final readonly class EventSubscriptions extends Resource
{
    protected const string PATH = 'event-subscriptions';

    public function get(string $id): EventSubscription
    {
        return $this->http->json('GET', $this->path($id))->record(EventSubscription::class);
    }

    /** @return list<EventSubscription> */
    public function list(): array
    {
        $response = $this->http->json('GET', self::PATH);
        $result = $response->body;
        if (! is_array($result->content ?? null) || ! array_is_list($result->content)) {
            throw new LexwareOfficeException('Expected a subscription list.', $response->status);
        }

        return array_map(fn ($item) => $response->item(EventSubscription::class, $item), $result->content);
    }

    public function create(SubscriptionInput $data): ActionResult
    {
        return $this->http->json('POST', self::PATH, $data)->record(ActionResult::class);
    }

    public function delete(string $id): void
    {
        $this->http->delete($this->path($id));
    }

    public function update(string $id, SubscriptionInput $data): ActionResult
    {
        $this->delete($id);
        try {
            return $this->create($data);
        } catch (Throwable $e) {
            throw new SubscriptionReplacementFailed($id, $e);
        }
    }
}
