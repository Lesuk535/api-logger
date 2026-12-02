<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Functional;

use ApiLogger\Core\Auth\Domain\Repository\UserRepositoryInterface;
use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class UserConsoleTest extends KernelTestCase
{
    public function testCreateAsksPasswordTwiceAndCreatesUser(): void
    {
        $tester = $this->command('api-logger:user:create');
        $tester->setInputs(['password1', 'password1']);

        $tester->execute(['email' => 'Admin@Example.com']);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('User admin@example.com created.', $tester->getDisplay());
        self::assertNotNull(self::getContainer()->get(UserRepositoryInterface::class)->findByEmail(new Email('admin@example.com')));
    }

    public function testCreateFailsWhenPasswordsDiffer(): void
    {
        $tester = $this->command('api-logger:user:create');
        $tester->setInputs(['password1', 'password2']);

        self::assertSame(Command::FAILURE, $tester->execute(['email' => 'admin@example.com']));
        self::assertStringContainsString('Passwords do not match.', $tester->getDisplay());
    }

    public function testCreateShowsDomainErrors(): void
    {
        $tester = $this->command('api-logger:user:create');
        $tester->setInputs(['short', 'short']);

        self::assertSame(Command::FAILURE, $tester->execute(['email' => 'admin@example.com']));
        self::assertStringContainsString('at least 8 characters', $tester->getDisplay());
    }

    public function testChangePasswordForUnknownUser(): void
    {
        $tester = $this->command('api-logger:user:change-password');
        $tester->setInputs(['password1', 'password1']);

        self::assertSame(Command::FAILURE, $tester->execute(['email' => 'ghost@example.com']));
        self::assertStringContainsString('There is no user with email ghost@example.com.', $tester->getDisplay());
    }

    public function testListShowsCreatedUsers(): void
    {
        $create = $this->command('api-logger:user:create');
        $create->setInputs(['password1', 'password1']);
        $create->execute(['email' => 'admin@example.com']);

        $list = $this->command('api-logger:user:list');
        $list->execute([]);

        $list->assertCommandIsSuccessful();
        self::assertStringContainsString('admin@example.com', $list->getDisplay());
    }

    public function testBootstrapSkipsWithoutEnv(): void
    {
        $tester = $this->command('api-logger:user:bootstrap');
        $tester->execute([]);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('not set, skipping', $tester->getDisplay());
    }

    private function command(string $name): CommandTester
    {
        return new CommandTester(new Application(self::bootKernel())->find($name));
    }
}
