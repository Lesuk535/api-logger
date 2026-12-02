<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Domain\Exception;

use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use ApiLogger\Core\Shared\Contract\Exception\NotFound;

final class UserNotFound extends NotFound
{
    public static function withEmail(Email $email): self
    {
        return new self("There is no user with email {$email->value}.");
    }

    public static function withId(int $id): self
    {
        return new self("There is no user with id {$id}.");
    }
}
