<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Presentation\Console;

use ApiLogger\Core\Auth\Application\Query\ListUsersHandler;
use ApiLogger\Core\Auth\Contract\DTO\UserView;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'api-logger:user:list', description: 'List users')]
final readonly class ListUsersConsoleCommand
{
    public function __construct(private ListUsersHandler $listUsers)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $rows = array_map(
            static fn (UserView $u): array => [
                $u->id,
                $u->email,
                $u->createdAt->format('Y-m-d H:i'),
            ],
            ($this->listUsers)(),
        );

        if ([] === $rows) {
            $io->note('No users yet. Create one with: bin/console api-logger:user:create <email>');

            return Command::SUCCESS;
        }

        $io->table(['ID', 'Email', 'Created'], $rows);

        return Command::SUCCESS;
    }
}
