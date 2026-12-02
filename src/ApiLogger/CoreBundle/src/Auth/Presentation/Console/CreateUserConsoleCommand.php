<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Presentation\Console;

use ApiLogger\Core\Auth\Application\Command\CreateUserHandler;
use ApiLogger\Core\Shared\Contract\Exception\DomainError;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'api-logger:user:create',
    description: 'Create a user who can sign in to the UI',
    help: <<<'HELP'
        Asks for the password twice (hidden):
          <info>bin/console %command.name% admin@example.com</info>

        In scripts, pass the password on STDIN:
          <info>echo "$PASSWORD" | bin/console %command.name% admin@example.com -n</info>
        HELP,
)]
final readonly class CreateUserConsoleCommand
{
    public function __construct(private CreateUserHandler $handler)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        InputInterface $input,
        #[Argument('Email used as the login')] string $email,
    ): int {
        try {
            ($this->handler)($email, PasswordPrompt::ask($input, $io));
        } catch (DomainError|PasswordPromptFailed $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $io->success(\sprintf('User %s created.', mb_strtolower(trim($email))));

        return Command::SUCCESS;
    }
}
