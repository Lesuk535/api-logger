<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Application\Command;

use ApiLogger\Core\Auth\Application\Port\PasswordHasherInterface;
use ApiLogger\Core\Auth\Domain\Entity\User;
use ApiLogger\Core\Auth\Domain\Exception\UserAlreadyExists;
use ApiLogger\Core\Auth\Domain\Repository\UserRepositoryInterface;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use ApiLogger\Core\Auth\Domain\ValueObject\PlainPassword;
use Psr\Log\LoggerInterface;
use SensitiveParameter;

final readonly class CreateUserHandler
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PasswordHasherInterface $hasher,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(string $email, #[SensitiveParameter] string $plainPassword): int
    {
        $email = new Email($email);
        $password = new PlainPassword($plainPassword);

        if (null !== $this->users->findByEmail($email)) {
            throw UserAlreadyExists::withEmail($email);
        }

        $user = User::register($email, $this->hasher->hash($password));
        $this->users->save($user);

        $this->logger->info('User created.', ['user_id' => $user->id, 'email' => $user->email]);

        return $user->id;
    }
}
