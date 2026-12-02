<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Integration;

use ApiLogger\Core\Auth\Application\Query\UserReadRepositoryInterface;
use ApiLogger\Core\Auth\Contract\DTO\UserView;
use ApiLogger\Core\Auth\Domain\Entity\User;
use ApiLogger\Core\Auth\Domain\Repository\UserRepositoryInterface;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use DateTimeImmutable;
use ReflectionProperty;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class UserReadRepositoryTest extends KernelTestCase
{
    public function testListsUsersOldestFirstAsViews(): void
    {
        $users = self::getContainer()->get(UserRepositoryInterface::class);
        $newer = User::register(new Email('newer@example.com'), 'hash-1');
        $older = User::register(new Email('older@example.com'), 'hash-2');
        new ReflectionProperty(User::class, 'createdAt')->setValue($older, new DateTimeImmutable('-1 day'));
        $users->save($newer);
        $users->save($older);

        $views = self::getContainer()->get(UserReadRepositoryInterface::class)->listAll();

        self::assertSame(['older@example.com', 'newer@example.com'], array_map(static fn (UserView $v): string => $v->email, $views));
        self::assertSame($older->id, $views[0]->id);
        self::assertSame($older->createdAt->format('Y-m-d H:i:s'), $views[0]->createdAt->format('Y-m-d H:i:s'));
    }

    public function testEmptyList(): void
    {
        self::assertSame([], self::getContainer()->get(UserReadRepositoryInterface::class)->listAll());
    }

    public function testFindsOneUserById(): void
    {
        $user = User::register(new Email('admin@example.com'), 'hash');
        self::getContainer()->get(UserRepositoryInterface::class)->save($user);

        $view = self::getContainer()->get(UserReadRepositoryInterface::class)->findById($user->id);

        self::assertSame([$user->id, 'admin@example.com'], [$view?->id, $view?->email]);
    }

    public function testFindByIdReturnsNullForUnknownId(): void
    {
        self::assertNull(self::getContainer()->get(UserReadRepositoryInterface::class)->findById(999_999));
    }
}
