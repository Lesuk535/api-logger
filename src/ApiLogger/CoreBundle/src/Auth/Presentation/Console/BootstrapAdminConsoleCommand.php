<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Presentation\Console;

use ApiLogger\Core\Auth\Application\Command\BootstrapAdminHandler;
use ApiLogger\Core\Auth\Application\Command\BootstrapResult;
use ApiLogger\Core\Shared\Contract\Exception\DomainError;
use SensitiveParameter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'api-logger:user:bootstrap', description: 'Create the first user from API_LOGGER_ADMIN_* env vars (only if there are no users)')]
final readonly class BootstrapAdminConsoleCommand
{
    public function __construct(
        private BootstrapAdminHandler $handler,
        #[Autowire('%env(default::API_LOGGER_ADMIN_EMAIL)%')]
        private ?string $email,
        #[Autowire('%env(default::API_LOGGER_ADMIN_PASSWORD)%')]
        #[SensitiveParameter]
        private ?string $password,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        if (null === $this->email || '' === $this->email || null === $this->password || '' === $this->password) {
            $io->writeln('API_LOGGER_ADMIN_EMAIL / API_LOGGER_ADMIN_PASSWORD not set, skipping. Create a user with: bin/console api-logger:user:create <email>');

            return Command::SUCCESS;
        }

        try {
            $result = ($this->handler)($this->email, $this->password);
        } catch (DomainError $e) {
            $io->error('API_LOGGER_ADMIN_* is invalid: '.$e->getMessage());

            return Command::FAILURE;
        }

        match ($result) {
            BootstrapResult::Created => $io->success(\sprintf('Created user %s from API_LOGGER_ADMIN_EMAIL.', mb_strtolower(trim((string) $this->email)))),
            BootstrapResult::UsersAlreadyExist => $io->writeln('Users already exist, API_LOGGER_ADMIN_* ignored.'),
        };

        return Command::SUCCESS;
    }
}
