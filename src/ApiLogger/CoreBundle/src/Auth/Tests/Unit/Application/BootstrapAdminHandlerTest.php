<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Unit\Application;

use ApiLogger\Core\Auth\Application\Command\BootstrapAdminHandler;
use ApiLogger\Core\Auth\Application\Command\BootstrapResult;
use ApiLogger\Core\Auth\Application\Command\CreateUserHandler;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use ApiLogger\Core\Auth\Tests\Support\FakePasswordHasher;
use ApiLogger\Core\Auth\Tests\Support\InMemoryUserRepository;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class BootstrapAdminHandlerTest extends TestCase
{
    private InMemoryUserRepository $users;

    private BootstrapAdminHandler $bootstrap;

    protected function setUp(): void
    {
        $this->users = new InMemoryUserRepository();
        $this->bootstrap = new BootstrapAdminHandler(
            $this->users,
            new CreateUserHandler($this->users, new FakePasswordHasher(), new NullLogger()),
        );
    }

    public function testCreatesFirstUserWhenEmpty(): void
    {
        self::assertSame(BootstrapResult::Created, ($this->bootstrap)('admin@example.com', 'password1'));
        self::assertNotNull($this->users->findByEmail(new Email('admin@example.com')));
    }

    public function testDoesNothingOnceUsersExist(): void
    {
        ($this->bootstrap)('admin@example.com', 'password1');

        self::assertSame(BootstrapResult::UsersAlreadyExist, ($this->bootstrap)('other@example.com', 'password2'));
        self::assertNull($this->users->findByEmail(new Email('other@example.com')));
    }
}
