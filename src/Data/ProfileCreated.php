<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Data;

final readonly class ProfileCreated extends Record
{
    public function __construct(
        public string $userId,
        public string $userName,
        public string $userEmail,
        public string $date,
    ) {}
}
