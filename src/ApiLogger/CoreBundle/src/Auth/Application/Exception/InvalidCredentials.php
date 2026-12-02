<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Application\Exception;

use ApiLogger\Core\Shared\Contract\Exception\AuthenticationFailed;

final class InvalidCredentials extends AuthenticationFailed
{
    public static function create(): self
    {
        return new self('Invalid credentials.');
    }
}
