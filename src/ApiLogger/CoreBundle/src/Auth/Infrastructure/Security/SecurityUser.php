<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Infrastructure\Security;

use ApiLogger\Core\Auth\Domain\Entity\User;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final readonly class SecurityUser implements UserInterface, PasswordAuthenticatedUserInterface
{
    /**
     * @param non-empty-string $email
     */
    private function __construct(
        public int $id,
        public string $email,
        private string $passwordHash,
    ) {
    }

    public static function fromUser(User $user): self
    {
        /** @var non-empty-string $email */
        $email = $user->email;

        return new self($user->id, $email, $user->passwordHash);
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        return ['ROLE_USER'];
    }

    public function getPassword(): string
    {
        return $this->passwordHash;
    }
}
