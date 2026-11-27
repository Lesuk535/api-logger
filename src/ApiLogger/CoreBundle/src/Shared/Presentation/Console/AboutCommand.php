<?php

declare(strict_types=1);

namespace ApiLogger\Core\Shared\Presentation\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Lists the api-logger bundles the kernel booted: the core plus every installed plugin.
 *
 * Doubles as the smoke test for the packaging setup — if this command shows up in
 * `bin/console list`, the bundle, its autoloading and its service wiring are all live.
 */
#[AsCommand(name: 'api-logger:about', description: 'Show the installed api-logger packages')]
final class AboutCommand extends Command
{
    /**
     * @param array<string, class-string> $bundles
     */
    public function __construct(
        #[Autowire('%kernel.bundles%')]
        private readonly array $bundles,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('api-logger');

        $rows = [];
        foreach ($this->bundles as $name => $class) {
            if (str_starts_with($class, 'ApiLogger\\')) {
                $rows[] = [$name, $class];
            }
        }

        $io->table(['Bundle', 'Class'], $rows);

        return Command::SUCCESS;
    }
}
