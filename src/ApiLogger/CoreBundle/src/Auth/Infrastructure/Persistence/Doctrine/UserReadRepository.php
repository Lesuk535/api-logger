<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Infrastructure\Persistence\Doctrine;

use ApiLogger\Core\Auth\Application\Query\UserReadRepositoryInterface;
use ApiLogger\Core\Auth\Contract\DTO\UserView;
use ApiLogger\Core\Auth\Domain\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

final readonly class UserReadRepository implements UserReadRepositoryInterface
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function listAll(): array
    {
        /** @var list<UserView> $users */
        $users = $this->views()
            ->orderBy('u.createdAt')
            ->addOrderBy('u.id')
            ->getQuery()
            ->getResult();

        return $users;
    }

    public function findById(int $id): ?UserView
    {
        /** @var UserView|null $user */
        $user = $this->views()
            ->where('u.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();

        return $user;
    }

    private function views(): QueryBuilder
    {
        return $this->em->createQueryBuilder()
            ->select(\sprintf('NEW %s(u.id, u.email, u.createdAt)', UserView::class))
            ->from(User::class, 'u');
    }
}
