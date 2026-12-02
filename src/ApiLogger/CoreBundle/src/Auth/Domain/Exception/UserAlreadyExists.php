<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Domain\Exception;

use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use ApiLogger\Core\Shared\Contract\Exception\Conflict;

final class UserAlreadyExists extends Conflict
{
    public static function withEmail(Email $email): self
    {
        return new self("A user with email {$email->value} already exists.");
    }
}
