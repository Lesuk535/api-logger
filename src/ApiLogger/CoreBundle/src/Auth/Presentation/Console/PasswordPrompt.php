<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Presentation\Console;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

final class PasswordPrompt
{
    public static function ask(InputInterface $input, SymfonyStyle $io): string
    {
        if (!$input->isInteractive()) {
            $line = fgets(\STDIN);
            if (false === $line || '' === trim($line)) {
                throw new PasswordPromptFailed('Pass the password on STDIN when running non-interactively.');
            }

            return rtrim($line, "\r\n");
        }

        $password = (string) $io->askHidden('Password');
        $repeat = (string) $io->askHidden('Repeat password');

        if ($password !== $repeat) {
            throw new PasswordPromptFailed('Passwords do not match.');
        }

        return $password;
    }
}
