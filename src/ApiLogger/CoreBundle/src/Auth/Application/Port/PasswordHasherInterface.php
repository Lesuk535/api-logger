<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Application\Port;

use ApiLogger\Core\Auth\Domain\ValueObject\PlainPassword;
use SensitiveParameter;

interface PasswordHasherInterface
{
    public function hash(PlainPassword $password): string;

    public function verify(string $passwordHash, #[SensitiveParameter] string $plainPassword): bool;

    public function needsRehash(string $passwordHash): bool;
}
