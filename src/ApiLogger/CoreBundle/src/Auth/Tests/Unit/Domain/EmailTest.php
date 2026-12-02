<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Unit\Domain;

use ApiLogger\Core\Auth\Domain\Exception\InvalidEmail;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailTest extends TestCase
{
    public function testNormalisesCaseAndWhitespace(): void
    {
        self::assertSame('admin@example.com', new Email('  Admin@Example.COM ')->value);
    }

    #[DataProvider('invalidEmails')]
    public function testRejectsInvalidValues(string $value): void
    {
        $this->expectException(InvalidEmail::class);

        new Email($value);
    }

    #[DataProvider('invalidEmails')]
    public function testTryFromReturnsNullForInvalidValues(string $value): void
    {
        self::assertNull(Email::tryFrom($value));
    }

    public function testTryFromReturnsTheNormalisedEmail(): void
    {
        self::assertSame('admin@example.com', Email::tryFrom(' Admin@Example.com')?->value);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidEmails(): iterable
    {
        yield 'empty' => [''];
        yield 'no at' => ['admin.example.com'];
        yield 'no domain' => ['admin@'];
        yield 'longer than 180' => [str_repeat('a', 171).'@example.com'];
    }
}
