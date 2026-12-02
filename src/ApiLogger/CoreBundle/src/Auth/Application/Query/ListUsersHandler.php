<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Application\Query;

use ApiLogger\Core\Auth\Contract\DTO\UserView;

final readonly class ListUsersHandler
{
    public function __construct(private UserReadRepositoryInterface $reads)
    {
    }

    /** @return list<UserView> */
    public function __invoke(): array
    {
        return $this->reads->listAll();
    }
}
