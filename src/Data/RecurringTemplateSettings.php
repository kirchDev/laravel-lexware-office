<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Enums\ExecutionInterval;
use KirchDev\LexwareOffice\Enums\ExecutionStatus;
use KirchDev\LexwareOffice\Enums\ShippingType;

final readonly class RecurringTemplateSettings extends Record
{
    public function __construct(
        public string $id,
        public bool $finalize,
        public ShippingType $shippingType,
        public ExecutionInterval $executionInterval,
        public ExecutionStatus $executionStatus,
        public ?string $startDate = null,
        public ?string $endDate = null,
        public ?bool $retroactiveInvoice = null,
        public ?string $nextExecutionDate = null,
        public ?string $lastExecutionDate = null,
        public ?bool $lastExecutionFailed = null,
        public ?string $lastExecutionErrorMessage = null,
    ) {}
}
