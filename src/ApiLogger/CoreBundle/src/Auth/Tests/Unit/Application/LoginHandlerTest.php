<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Unit\Application;

use ApiLogger\Core\Auth\Application\Command\LoginHandler;
use ApiLogger\Core\Auth\Application\Exception\InvalidCredentials;
use ApiLogger\Core\Auth\Application\Exception\TooManyLoginAttempts;
use ApiLogger\Core\Auth\Domain\Entity\User;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use ApiLogger\Core\Auth\Tests\Support\FakeLoginRateLimiter;
use ApiLogger\Core\Auth\Tests\Support\FakePasswordHasher;
use ApiLogger\Core\Auth\Tests\Support\FakeTokenIssuer;
use ApiLogger\Core\Auth\Tests\Support\InMemoryUserRepository;
use ApiLogger\Core\Auth\Tests\Support\SpyLogger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LoginHandlerTest extends TestCase
{
    private const string IP = '10.0.0.1';

    private InMemoryUserRepository $users;

    private FakeLoginRateLimiter $limiter;

    private SpyLogger $logger;

    private LoginHandler $login;

    private User $admin;

    protected function setUp(): void
    {
        $this->users = new InMemoryUserRepository();
        $this->admin = User::register(new Email('admin@example.com'), 'hashed:password1');
        $this->users->save($this->admin);
        $this->limiter = new FakeLoginRateLimiter(limit: 3);
        $this->logger = new SpyLogger();
        $this->login = new LoginHandler(
            $this->users,
            new FakePasswordHasher(),
            $this->limiter,
            new FakeTokenIssuer(),
            $this->logger,
        );
    }

    public function testIssuesTokenForValidCredentials(): void
    {
        $token = ($this->login)('Admin@Example.com', 'password1', self::IP);

        self::assertSame("token-for-{$this->admin->id}", $token);
        self::assertSame([[
            'level' => 'info',
            'message' => 'Login succeeded.',
            'context' => ['user_id' => $this->admin->id, 'ip' => self::IP],
        ]], $this->logger->records);
    }

    #[DataProvider('badCredentials')]
    public function testRejectsBadCredentialsWithTheSameError(string $email, string $password): void
    {
        try {
            ($this->login)($email, $password, self::IP);
            self::fail('Expected InvalidCredentials.');
        } catch (InvalidCredentials $e) {
            self::assertSame('Invalid credentials.', $e->getMessage());
        }

        self::assertSame([[
            'level' => 'warning',
            'message' => 'Login failed.',
            'context' => ['email' => mb_strtolower($email), 'ip' => self::IP, 'reason' => 'invalid_credentials'],
        ]], $this->logger->records);
    }

    /** @return iterable<string, array{string, string}> */
    public static function badCredentials(): iterable
    {
        yield 'wrong password' => ['admin@example.com', 'password2'];
        yield 'unknown email' => ['ghost@example.com', 'password1'];
        yield 'not an email' => ['not-an-email', 'password1'];
    }

    public function testThrottlesEvenTheCorrectPasswordAfterTooManyAttempts(): void
    {
        for ($i = 0; $i < 3; ++$i) {
            $this->attempt('admin@example.com', 'wrong-password');
        }

        try {
            ($this->login)('admin@example.com', 'password1', self::IP);
            self::fail('Expected TooManyLoginAttempts.');
        } catch (TooManyLoginAttempts $e) {
            self::assertSame(60, $e->retryAfterSeconds);
        }

        self::assertSame('too_many_attempts', $this->logger->records[3]['context']['reason'] ?? null);
    }

    public function testSuccessResetsTheAttemptCounter(): void
    {
        $this->attempt('admin@example.com', 'wrong-password');
        $this->attempt('admin@example.com', 'wrong-password');

        ($this->login)('admin@example.com', 'password1', self::IP);

        self::assertSame([], $this->limiter->attempts);
    }

    public function testRehashesOutdatedHashOnSuccess(): void
    {
        $this->admin->changePasswordHash('legacy:password1');

        ($this->login)('admin@example.com', 'password1', self::IP);

        self::assertSame('hashed:password1', $this->users->findByEmail(new Email('admin@example.com'))?->passwordHash);
    }

    private function attempt(string $email, string $password): void
    {
        try {
            ($this->login)($email, $password, self::IP);
        } catch (InvalidCredentials) {
        }
    }
}
