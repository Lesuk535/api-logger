<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Infrastructure\Security;

use ApiLogger\Core\Auth\Application\Port\PasswordHasherInterface;
use ApiLogger\Core\Auth\Domain\ValueObject\PlainPassword;
use SensitiveParameter;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface as SymfonyPasswordHasherInterface;

final readonly class PasswordHasher implements PasswordHasherInterface
{
    public function __construct(private PasswordHasherFactoryInterface $factory)
    {
    }

    public function hash(PlainPassword $password): string
    {
        return $this->hasher()->hash($password->value);
    }

    public function verify(string $passwordHash, #[SensitiveParameter] string $plainPassword): bool
    {
        return $this->hasher()->verify($passwordHash, $plainPassword);
    }

    public function needsRehash(string $passwordHash): bool
    {
        return $this->hasher()->needsRehash($passwordHash);
    }

    private function hasher(): SymfonyPasswordHasherInterface
    {
        return $this->factory->getPasswordHasher(SecurityUser::class);
    }
}
