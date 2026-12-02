<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Integration;

use ApiLogger\Core\Auth\Domain\Entity\User;
use ApiLogger\Core\Auth\Domain\Repository\UserRepositoryInterface;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class UserRepositoryTest extends KernelTestCase
{
    private UserRepositoryInterface $users;

    protected function setUp(): void
    {
        $this->users = self::getContainer()->get(UserRepositoryInterface::class);
    }

    public function testSaveAssignsIdAndFindsByEmail(): void
    {
        $user = User::register(new Email('admin@example.com'), 'hash-1');
        $this->users->save($user);
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        $found = $this->users->findByEmail(new Email('ADMIN@example.com'));

        self::assertNotNull($found);
        self::assertNotSame($user, $found);
        self::assertSame($user->id, $found->id);
        self::assertSame('hash-1', $found->passwordHash);
    }

    public function testSavePersistsChanges(): void
    {
        $user = User::register(new Email('admin@example.com'), 'hash-1');
        $this->users->save($user);

        $user->changePasswordHash('hash-2');
        $this->users->save($user);
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        self::assertSame('hash-2', $this->users->findByEmail(new Email('admin@example.com'))?->passwordHash);
    }

    public function testFindByEmailReturnsNullForUnknown(): void
    {
        self::assertNull($this->users->findByEmail(new Email('ghost@example.com')));
    }

    public function testHasAny(): void
    {
        self::assertFalse($this->users->hasAny());

        $this->users->save(User::register(new Email('admin@example.com'), 'hash-1'));

        self::assertTrue($this->users->hasAny());
    }
}
