<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Support;

use ApiLogger\Core\Auth\Application\Port\PasswordHasherInterface;
use ApiLogger\Core\Auth\Domain\ValueObject\PlainPassword;

final class FakePasswordHasher implements PasswordHasherInterface
{
    public function hash(PlainPassword $password): string
    {
        return 'hashed:'.$password->value;
    }

    public function verify(string $passwordHash, string $plainPassword): bool
    {
        return \in_array($passwordHash, ['hashed:'.$plainPassword, 'legacy:'.$plainPassword], true);
    }

    public function needsRehash(string $passwordHash): bool
    {
        return str_starts_with($passwordHash, 'legacy:');
    }
}
