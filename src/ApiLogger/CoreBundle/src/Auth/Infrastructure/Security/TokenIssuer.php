<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Infrastructure\Security;

use ApiLogger\Core\Auth\Application\Port\TokenIssuerInterface;
use ApiLogger\Core\Auth\Domain\Entity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;

final readonly class TokenIssuer implements TokenIssuerInterface
{
    public function __construct(private JWTTokenManagerInterface $jwt)
    {
    }

    public function issueFor(User $user): string
    {
        return $this->jwt->create(SecurityUser::fromUser($user));
    }
}
