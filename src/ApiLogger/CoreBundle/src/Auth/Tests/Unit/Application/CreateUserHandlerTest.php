<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Unit\Application;

use ApiLogger\Core\Auth\Application\Command\CreateUserHandler;
use ApiLogger\Core\Auth\Domain\Exception\InvalidEmail;
use ApiLogger\Core\Auth\Domain\Exception\PasswordTooShort;
use ApiLogger\Core\Auth\Domain\Exception\UserAlreadyExists;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use ApiLogger\Core\Auth\Tests\Support\FakePasswordHasher;
use ApiLogger\Core\Auth\Tests\Support\InMemoryUserRepository;
use ApiLogger\Core\Auth\Tests\Support\SpyLogger;
use PHPUnit\Framework\TestCase;

final class CreateUserHandlerTest extends TestCase
{
    private InMemoryUserRepository $users;

    private SpyLogger $logger;

    private CreateUserHandler $createUser;

    protected function setUp(): void
    {
        $this->users = new InMemoryUserRepository();
        $this->logger = new SpyLogger();
        $this->createUser = new CreateUserHandler($this->users, new FakePasswordHasher(), $this->logger);
    }

    public function testCreatesUserWithHashedPassword(): void
    {
        $id = ($this->createUser)('Admin@Example.com', 'password1');

        $user = $this->users->findByEmail(new Email('admin@example.com'));
        self::assertNotNull($user);
        self::assertSame($id, $user->id);
        self::assertSame('hashed:password1', $user->passwordHash);
        self::assertSame([[
            'level' => 'info',
            'message' => 'User created.',
            'context' => ['user_id' => $id, 'email' => 'admin@example.com'],
        ]], $this->logger->records);
    }

    public function testRejectsDuplicateEmailCaseInsensitively(): void
    {
        ($this->createUser)('admin@example.com', 'password1');

        $this->expectException(UserAlreadyExists::class);

        ($this->createUser)('ADMIN@example.com', 'password2');
    }

    public function testRejectsInvalidEmail(): void
    {
        $this->expectException(InvalidEmail::class);

        ($this->createUser)('not-an-email', 'password1');
    }

    public function testRejectsShortPasswordWithoutSaving(): void
    {
        try {
            ($this->createUser)('admin@example.com', 'short');
            self::fail('Expected PasswordTooShort.');
        } catch (PasswordTooShort) {
        }

        self::assertFalse($this->users->hasAny());
        self::assertSame([], $this->logger->records);
    }
}
