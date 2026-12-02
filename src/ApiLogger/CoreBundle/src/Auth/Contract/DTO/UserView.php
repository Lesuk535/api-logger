<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Contract\DTO;

use DateTimeImmutable;

final readonly class UserView
{
    public function __construct(
        public int $id,
        public string $email,
        public DateTimeImmutable $createdAt,
    ) {
    }
}
