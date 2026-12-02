<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Application\Query;

use ApiLogger\Core\Auth\Contract\DTO\UserView;
use ApiLogger\Core\Auth\Domain\Exception\UserNotFound;

final readonly class GetUserHandler
{
    public function __construct(private UserReadRepositoryInterface $reads)
    {
    }

    /**
     * @throws UserNotFound
     */
    public function __invoke(int $id): UserView
    {
        return $this->reads->findById($id) ?? throw UserNotFound::withId($id);
    }
}
