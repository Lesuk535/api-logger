<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Unit\Application;

use ApiLogger\Core\Auth\Application\Command\ChangePasswordHandler;
use ApiLogger\Core\Auth\Domain\Entity\User;
use ApiLogger\Core\Auth\Domain\Exception\PasswordTooShort;
use ApiLogger\Core\Auth\Domain\Exception\UserNotFound;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use ApiLogger\Core\Auth\Tests\Support\FakePasswordHasher;
use ApiLogger\Core\Auth\Tests\Support\InMemoryUserRepository;
use ApiLogger\Core\Auth\Tests\Support\SpyLogger;
use PHPUnit\Framework\TestCase;

final class ChangePasswordHandlerTest extends TestCase
{
    private InMemoryUserRepository $users;

    private SpyLogger $logger;

    private ChangePasswordHandler $changePassword;

    protected function setUp(): void
    {
        $this->users = new InMemoryUserRepository();
        $this->users->save(User::register(new Email('admin@example.com'), 'hashed:old-password'));
        $this->logger = new SpyLogger();
        $this->changePassword = new ChangePasswordHandler($this->users, new FakePasswordHasher(), $this->logger);
    }

    public function testStoresNewHash(): void
    {
        ($this->changePassword)('Admin@Example.com', 'new-password');

        $user = $this->users->findByEmail(new Email('admin@example.com'));
        self::assertNotNull($user);
        self::assertSame('hashed:new-password', $user->passwordHash);
        self::assertSame([[
            'level' => 'info',
            'message' => 'Password changed.',
            'context' => ['user_id' => $user->id],
        ]], $this->logger->records);
    }

    public function testUnknownUser(): void
    {
        $this->expectException(UserNotFound::class);

        ($this->changePassword)('ghost@example.com', 'new-password');
    }

    public function testShortPasswordKeepsOldHash(): void
    {
        try {
            ($this->changePassword)('admin@example.com', 'short');
            self::fail('Expected PasswordTooShort.');
        } catch (PasswordTooShort) {
        }

        self::assertSame('hashed:old-password', $this->users->findByEmail(new Email('admin@example.com'))?->passwordHash);
        self::assertSame([], $this->logger->records);
    }
}
