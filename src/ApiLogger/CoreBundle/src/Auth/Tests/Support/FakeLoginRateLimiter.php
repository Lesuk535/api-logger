<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Support;

use ApiLogger\Core\Auth\Application\Exception\TooManyLoginAttempts;
use ApiLogger\Core\Auth\Application\Port\LoginRateLimiterInterface;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;

final class FakeLoginRateLimiter implements LoginRateLimiterInterface
{
    /** @var array<string, int> */
    public private(set) array $attempts = [];

    public function __construct(private readonly int $limit = 5)
    {
    }

    public function consume(Email $email, string $clientIp): void
    {
        $key = "{$email->value}|{$clientIp}";
        $this->attempts[$key] = ($this->attempts[$key] ?? 0) + 1;

        if ($this->attempts[$key] > $this->limit) {
            throw TooManyLoginAttempts::retryAfter(60);
        }
    }

    public function reset(Email $email, string $clientIp): void
    {
        unset($this->attempts["{$email->value}|{$clientIp}"]);
    }
}
