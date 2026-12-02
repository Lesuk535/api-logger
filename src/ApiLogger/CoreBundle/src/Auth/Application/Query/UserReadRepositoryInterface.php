<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Application\Query;

use ApiLogger\Core\Auth\Contract\DTO\UserView;

interface UserReadRepositoryInterface
{
    /** @return list<UserView> */
    public function listAll(): array;

    public function findById(int $id): ?UserView;
}
