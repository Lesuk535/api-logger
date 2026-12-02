<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Support;

use ApiLogger\Core\Auth\Application\Port\TokenIssuerInterface;
use ApiLogger\Core\Auth\Domain\Entity\User;

final class FakeTokenIssuer implements TokenIssuerInterface
{
    public function issueFor(User $user): string
    {
        return "token-for-{$user->id}";
    }
}
