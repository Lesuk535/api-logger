<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Infrastructure\Security;

use ApiLogger\Core\Auth\Application\Exception\TooManyLoginAttempts;
use ApiLogger\Core\Auth\Application\Port\LoginRateLimiterInterface;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use Symfony\Component\RateLimiter\LimiterInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

final readonly class LoginRateLimiter implements LoginRateLimiterInterface
{
    public function __construct(private RateLimiterFactoryInterface $authLoginLimiter)
    {
    }

    public function consume(Email $email, string $clientIp): void
    {
        $limit = $this->limiter($email, $clientIp)->consume();

        if (!$limit->isAccepted()) {
            throw TooManyLoginAttempts::retryAfter(max(1, $limit->getRetryAfter()->getTimestamp() - time()));
        }
    }

    public function reset(Email $email, string $clientIp): void
    {
        $this->limiter($email, $clientIp)->reset();
    }

    private function limiter(Email $email, string $clientIp): LimiterInterface
    {
        return $this->authLoginLimiter->create("{$email->value}|{$clientIp}");
    }
}
