<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Presentation\Console;

use ApiLogger\Core\Auth\Application\Command\ChangePasswordHandler;
use ApiLogger\Core\Shared\Contract\Exception\DomainError;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'api-logger:user:change-password', description: 'Set a new password for a user')]
final readonly class ChangePasswordConsoleCommand
{
    public function __construct(private ChangePasswordHandler $handler)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        InputInterface $input,
        #[Argument('Email of the user')] string $email,
    ): int {
        try {
            ($this->handler)($email, PasswordPrompt::ask($input, $io));
        } catch (DomainError|PasswordPromptFailed $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $io->success('Password changed. Tokens issued before stay valid until they expire.');

        return Command::SUCCESS;
    }
}
