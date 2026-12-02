<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Application\Command;

use ApiLogger\Core\Auth\Application\Port\PasswordHasherInterface;
use ApiLogger\Core\Auth\Domain\Exception\InvalidEmail;
use ApiLogger\Core\Auth\Domain\Exception\PasswordTooLong;
use ApiLogger\Core\Auth\Domain\Exception\PasswordTooShort;
use ApiLogger\Core\Auth\Domain\Exception\UserNotFound;
use ApiLogger\Core\Auth\Domain\Repository\UserRepositoryInterface;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use ApiLogger\Core\Auth\Domain\ValueObject\PlainPassword;
use Psr\Log\LoggerInterface;
use SensitiveParameter;

final readonly class ChangePasswordHandler
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PasswordHasherInterface $hasher,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @throws InvalidEmail
     * @throws UserNotFound
     * @throws PasswordTooShort
     * @throws PasswordTooLong
     */
    public function __invoke(string $email, #[SensitiveParameter] string $plainPassword): void
    {
        $email = new Email($email);
        $password = new PlainPassword($plainPassword);

        $user = $this->users->findByEmail($email) ?? throw UserNotFound::withEmail($email);
        $user->changePasswordHash($this->hasher->hash($password));
        $this->users->save($user);

        $this->logger->info('Password changed.', ['user_id' => $user->id]);
    }
}
