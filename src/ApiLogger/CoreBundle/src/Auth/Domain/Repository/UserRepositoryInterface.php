<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Domain\Repository;

use ApiLogger\Core\Auth\Domain\Entity\User;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;

interface UserRepositoryInterface
{
    public function save(User $user): void;

    public function findByEmail(Email $email): ?User;

    public function hasAny(): bool;
}
