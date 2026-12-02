<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Support;

use ApiLogger\Core\Auth\Domain\Entity\User;
use ApiLogger\Core\Auth\Domain\Repository\UserRepositoryInterface;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use ReflectionProperty;

final class InMemoryUserRepository implements UserRepositoryInterface
{
    /** @var array<int, User> */
    private array $users = [];

    private int $nextId = 1;

    public function save(User $user): void
    {
        $id = new ReflectionProperty(User::class, 'id');
        if (!$id->isInitialized($user)) {
            $id->setValue($user, $this->nextId++);
        }

        $this->users[$user->id] = $user;
    }

    public function findByEmail(Email $email): ?User
    {
        foreach ($this->users as $user) {
            if ($user->email === $email->value) {
                return $user;
            }
        }

        return null;
    }

    public function hasAny(): bool
    {
        return [] !== $this->users;
    }
}
