<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Application\Command;

use ApiLogger\Core\Auth\Domain\Repository\UserRepositoryInterface;
use SensitiveParameter;

final readonly class BootstrapAdminHandler
{
    public function __construct(
        private UserRepositoryInterface $users,
        private CreateUserHandler $createUser,
    ) {
    }

    public function __invoke(string $email, #[SensitiveParameter] string $plainPassword): BootstrapResult
    {
        if ($this->users->hasAny()) {
            return BootstrapResult::UsersAlreadyExist;
        }

        ($this->createUser)($email, $plainPassword);

        return BootstrapResult::Created;
    }
}
