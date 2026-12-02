<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Application\Command;

use ApiLogger\Core\Auth\Application\Exception\InvalidCredentials;
use ApiLogger\Core\Auth\Application\Exception\TooManyLoginAttempts;
use ApiLogger\Core\Auth\Application\Port\LoginRateLimiterInterface;
use ApiLogger\Core\Auth\Application\Port\PasswordHasherInterface;
use ApiLogger\Core\Auth\Application\Port\TokenIssuerInterface;
use ApiLogger\Core\Auth\Domain\Entity\User;
use ApiLogger\Core\Auth\Domain\Repository\UserRepositoryInterface;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use ApiLogger\Core\Auth\Domain\ValueObject\PlainPassword;
use Psr\Log\LoggerInterface;
use SensitiveParameter;

final readonly class LoginHandler
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PasswordHasherInterface $hasher,
        private LoginRateLimiterInterface $limiter,
        private TokenIssuerInterface $tokens,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @throws InvalidCredentials
     * @throws TooManyLoginAttempts
     */
    public function __invoke(string $email, #[SensitiveParameter] string $plainPassword, string $clientIp): string
    {
        try {
            $user = $this->authenticate($email, $plainPassword, $clientIp);
        } catch (InvalidCredentials|TooManyLoginAttempts $e) {
            $this->logger->warning('Login failed.', [
                'email' => mb_strtolower(trim($email)),
                'ip' => $clientIp,
                'reason' => $e instanceof TooManyLoginAttempts ? 'too_many_attempts' : 'invalid_credentials',
            ]);

            throw $e;
        }

        $this->logger->info('Login succeeded.', ['user_id' => $user->id, 'ip' => $clientIp]);

        return $this->tokens->issueFor($user);
    }

    /**
     * @throws InvalidCredentials
     * @throws TooManyLoginAttempts
     */
    private function authenticate(string $email, #[SensitiveParameter] string $plainPassword, string $clientIp): User
    {
        $email = Email::tryFrom($email) ?? throw InvalidCredentials::create();
        $this->limiter->consume($email, $clientIp);

        $user = $this->users->findByEmail($email);
        if (null === $user || !$this->hasher->verify($user->passwordHash, $plainPassword)) {
            throw InvalidCredentials::create();
        }

        $this->limiter->reset($email, $clientIp);

        if ($this->hasher->needsRehash($user->passwordHash)) {
            $user->changePasswordHash($this->hasher->hash(new PlainPassword($plainPassword)));
            $this->users->save($user);
        }

        return $user;
    }
}
