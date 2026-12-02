<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Domain\Exception;

use ApiLogger\Core\Shared\Contract\Exception\ValidationFailed;

final class PasswordTooShort extends ValidationFailed
{
    public static function minimum(int $length): self
    {
        return new self("The password must be at least {$length} characters long.");
    }
}
