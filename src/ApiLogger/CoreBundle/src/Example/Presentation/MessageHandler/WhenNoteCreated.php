<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Presentation\MessageHandler;

use ApiLogger\Core\Example\Contract\Event\NoteCreated;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Async entry point — reacts to the NoteCreated event (here a harmless side effect:
 * write a log line). Any OTHER module would subscribe the same way: just a handler
 * type-hinting ApiLogger\Core\Example\Contract\Event\NoteCreated (a Contract import).
 *
 * Unrouted in messenger.yaml → handled synchronously in-process. Route it to the
 * "async" transport to run it in a background worker instead.
 */
#[AsMessageHandler]
final readonly class WhenNoteCreated
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public function __invoke(NoteCreated $event): void
    {
        $this->logger->info('Note created', [
            'noteId' => $event->noteId,
            'title' => $event->title,
        ]);
    }
}
