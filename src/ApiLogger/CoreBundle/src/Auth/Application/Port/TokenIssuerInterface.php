<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Application\Port;

use ApiLogger\Core\Auth\Domain\Entity\User;

interface TokenIssuerInterface
{
    public function issueFor(User $user): string;
}
