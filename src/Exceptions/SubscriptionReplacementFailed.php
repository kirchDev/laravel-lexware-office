<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Exceptions;

use stdClass;
use Throwable;

final class SubscriptionReplacementFailed extends LexwareOfficeException
{
    public function __construct(public readonly string $deletedId, Throwable $cause)
    {
        $apiError = $cause instanceof LexwareOfficeException ? $cause : null;
        parent::__construct("Subscription {$deletedId} was deleted. Check subscriptions before retrying creation.", $apiError?->status, $apiError->error ?? new stdClass, $cause);
    }
}
