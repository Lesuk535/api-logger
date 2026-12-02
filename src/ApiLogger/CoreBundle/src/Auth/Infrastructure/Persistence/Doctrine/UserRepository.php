<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Infrastructure\Persistence\Doctrine;

use ApiLogger\Core\Auth\Domain\Entity\User;
use ApiLogger\Core\Auth\Domain\Repository\UserRepositoryInterface;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use Doctrine\ORM\EntityManagerInterface;

final readonly class UserRepository implements UserRepositoryInterface
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function save(User $user): void
    {
        $this->em->persist($user);
        $this->em->flush();
    }

    public function findByEmail(Email $email): ?User
    {
        return $this->em->getRepository(User::class)->findOneBy(['email' => $email->value]);
    }

    public function hasAny(): bool
    {
        return [] !== $this->em->createQueryBuilder()
            ->select('u.id')
            ->from(User::class, 'u')
            ->setMaxResults(1)
            ->getQuery()
            ->getScalarResult();
    }
}
