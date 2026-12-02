<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Application\Port;

use ApiLogger\Core\Auth\Application\Exception\TooManyLoginAttempts;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;

interface LoginRateLimiterInterface
{
    /**
     * @throws TooManyLoginAttempts
     */
    public function consume(Email $email, string $clientIp): void;

    public function reset(Email $email, string $clientIp): void;
}
