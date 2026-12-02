<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Domain\Exception;

use ApiLogger\Core\Shared\Contract\Exception\ValidationFailed;

final class InvalidEmail extends ValidationFailed
{
    public static function fromValue(string $value): self
    {
        return new self("{$value} is not a valid email.");
    }
}
