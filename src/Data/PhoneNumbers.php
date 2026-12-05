<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

use KirchDev\LexwareOffice\Support\ListOf;

final readonly class PhoneNumbers extends Record
{
    /**
     * @param  list<string>|null  $business
     * @param  list<string>|null  $office
     * @param  list<string>|null  $mobile
     * @param  list<string>|null  $private
     * @param  list<string>|null  $fax
     * @param  list<string>|null  $other
     */
    public function __construct(
        #[ListOf('string')] public ?array $business = null,
        #[ListOf('string')] public ?array $office = null,
        #[ListOf('string')] public ?array $mobile = null,
        #[ListOf('string')] public ?array $private = null,
        #[ListOf('string')] public ?array $fax = null,
        #[ListOf('string')] public ?array $other = null,
    ) {}
}
