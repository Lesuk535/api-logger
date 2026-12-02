<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Application\Exception;

use ApiLogger\Core\Shared\Contract\Exception\RateLimited;

final class TooManyLoginAttempts extends RateLimited
{
    public static function retryAfter(int $seconds): self
    {
        return new self("Too many failed login attempts. Try again in {$seconds} seconds.", $seconds);
    }
}
