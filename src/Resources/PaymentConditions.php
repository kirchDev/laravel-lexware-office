<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use KirchDev\LexwareOffice\Data\PaymentCondition;

final readonly class PaymentConditions extends Resource
{
    protected const string PATH = 'payment-conditions';

    /** @return list<PaymentCondition> */
    public function list(): array
    {
        return $this->http->list(self::PATH, PaymentCondition::class);
    }
}
