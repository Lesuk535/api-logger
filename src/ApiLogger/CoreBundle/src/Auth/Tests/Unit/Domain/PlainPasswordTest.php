<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Unit\Domain;

use ApiLogger\Core\Auth\Domain\Exception\PasswordTooLong;
use ApiLogger\Core\Auth\Domain\Exception\PasswordTooShort;
use ApiLogger\Core\Auth\Domain\ValueObject\PlainPassword;
use PHPUnit\Framework\TestCase;

final class PlainPasswordTest extends TestCase
{
    public function testAcceptsMinimumLength(): void
    {
        self::assertSame('12345678', new PlainPassword('12345678')->value);
    }

    public function testRejectsShorterPassword(): void
    {
        $this->expectException(PasswordTooShort::class);
        $this->expectExceptionMessage('at least 8 characters');

        new PlainPassword('1234567');
    }

    public function testCountsCharactersNotBytes(): void
    {
        self::assertSame('пароль12', new PlainPassword('пароль12')->value);
    }

    public function testAcceptsMaximumBytes(): void
    {
        self::assertSame(PlainPassword::MAX_BYTES, \strlen(new PlainPassword(str_repeat('a', PlainPassword::MAX_BYTES))->value));
    }

    public function testRejectsLongerPassword(): void
    {
        $this->expectException(PasswordTooLong::class);
        $this->expectExceptionMessage('at most 4096 bytes');

        new PlainPassword(str_repeat('a', PlainPassword::MAX_BYTES + 1));
    }

    public function testUpperLimitIsInBytesLikeTheHasher(): void
    {
        $this->expectException(PasswordTooLong::class);

        new PlainPassword(str_repeat('я', 2049));
    }
}
