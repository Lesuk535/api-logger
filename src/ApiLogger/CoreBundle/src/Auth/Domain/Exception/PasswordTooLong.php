<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Domain\Exception;

use ApiLogger\Core\Shared\Contract\Exception\ValidationFailed;

final class PasswordTooLong extends ValidationFailed
{
    public static function maximum(int $bytes): self
    {
        return new self("The password must be at most {$bytes} bytes long.");
    }
}
