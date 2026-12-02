<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Unit\Domain;

use ApiLogger\Core\Auth\Domain\Entity\User;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class UserTest extends TestCase
{
    public function testRegisterStoresNormalisedEmailAndHash(): void
    {
        $user = User::register(new Email('Admin@Example.com'), 'hash-1');

        self::assertSame('admin@example.com', $user->email);
        self::assertSame('hash-1', $user->passwordHash);
    }

    public function testChangePasswordHash(): void
    {
        $user = User::register(new Email('a@example.com'), 'hash-1');

        $user->changePasswordHash('hash-2');

        self::assertSame('hash-2', $user->passwordHash);
    }

    public function testIdIsNotAvailableBeforeSave(): void
    {
        $user = User::register(new Email('a@example.com'), 'hash-1');

        self::assertFalse(new ReflectionProperty(User::class, 'id')->isInitialized($user));
    }
}
