<?php

declare(strict_types=1);

namespace ApiLogger\Core\Shared\Contract\Exception;

abstract class RateLimited extends DomainError
{
    public function __construct(string $message, public readonly int $retryAfterSeconds)
    {
        parent::__construct($message);
    }
}
