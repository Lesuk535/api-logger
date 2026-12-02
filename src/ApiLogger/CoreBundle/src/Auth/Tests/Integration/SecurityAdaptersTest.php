<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Integration;

use ApiLogger\Core\Auth\Application\Exception\TooManyLoginAttempts;
use ApiLogger\Core\Auth\Application\Port\LoginRateLimiterInterface;
use ApiLogger\Core\Auth\Application\Port\PasswordHasherInterface;
use ApiLogger\Core\Auth\Domain\Entity\User;
use ApiLogger\Core\Auth\Domain\Repository\UserRepositoryInterface;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use ApiLogger\Core\Auth\Domain\ValueObject\PlainPassword;
use ApiLogger\Core\Auth\Infrastructure\Security\SecurityUser;
use ApiLogger\Core\Auth\Infrastructure\Security\UserProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;

final class SecurityAdaptersTest extends KernelTestCase
{
    public function testHashIsVerifiableByTheFirewallHasher(): void
    {
        $hash = self::getContainer()->get(PasswordHasherInterface::class)->hash(new PlainPassword('password1'));

        $firewallHasher = self::getContainer()->get(PasswordHasherFactoryInterface::class)->getPasswordHasher(SecurityUser::class);
        self::assertTrue($firewallHasher->verify($hash, 'password1'));
        self::assertFalse($firewallHasher->verify($hash, 'password2'));
    }

    public function testProviderLoadsUserByEmailInAnyCase(): void
    {
        $user = $this->createUser('admin@example.com');

        $loaded = $this->provider()->loadUserByIdentifier('Admin@Example.com');

        self::assertSame($user->id, $loaded->id);
        self::assertSame('admin@example.com', $loaded->getUserIdentifier());
        self::assertSame(['ROLE_USER'], $loaded->getRoles());
    }

    #[DataProvider('unknownIdentifiers')]
    public function testProviderRejectsUnknownOrInvalidIdentifier(string $identifier): void
    {
        $this->expectException(UserNotFoundException::class);

        $this->provider()->loadUserByIdentifier($identifier);
    }

    /** @return iterable<string, array{string}> */
    public static function unknownIdentifiers(): iterable
    {
        yield 'unknown email' => ['ghost@example.com'];
        yield 'not an email' => ['not-an-email'];
    }

    public function testHasherVerifiesItsOwnHash(): void
    {
        $hasher = self::getContainer()->get(PasswordHasherInterface::class);
        $hash = $hasher->hash(new PlainPassword('password1'));

        self::assertTrue($hasher->verify($hash, 'password1'));
        self::assertFalse($hasher->verify($hash, 'password2'));
        self::assertFalse($hasher->needsRehash($hash));
    }

    public function testRateLimiterRejectsTheSixthAttemptUntilReset(): void
    {
        $limiter = self::getContainer()->get(LoginRateLimiterInterface::class);
        $email = new Email('user-'.bin2hex(random_bytes(4)).'@example.com');

        for ($i = 0; $i < 5; ++$i) {
            $limiter->consume($email, '10.0.0.1');
        }
        $limiter->consume($email, '10.0.0.2');

        try {
            $limiter->consume($email, '10.0.0.1');
            self::fail('Expected TooManyLoginAttempts.');
        } catch (TooManyLoginAttempts $e) {
            self::assertGreaterThan(0, $e->retryAfterSeconds);
        }

        $limiter->reset($email, '10.0.0.1');
        $limiter->consume($email, '10.0.0.1');
    }

    private function createUser(string $email): User
    {
        $user = User::register(new Email($email), 'hash');
        self::getContainer()->get(UserRepositoryInterface::class)->save($user);

        return $user;
    }

    private function provider(): UserProvider
    {
        return self::getContainer()->get(UserProvider::class);
    }
}
