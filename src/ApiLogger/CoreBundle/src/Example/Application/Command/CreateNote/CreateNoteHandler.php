<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Application\Command\CreateNote;

use ApiLogger\Core\Example\Contract\Event\NoteCreated;
use ApiLogger\Core\Example\Domain\Entity\Note;
use ApiLogger\Core\Example\Domain\Repository\NoteRepositoryInterface;
use ApiLogger\Core\Example\Domain\ValueObject\NoteTitle;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * WRITE use-case. Thin orchestration: build the entity (it enforces its own rules),
 * persist it through the port, then announce the fact as a public event.
 */
final readonly class CreateNoteHandler
{
    public function __construct(
        private NoteRepositoryInterface $notes,
        private MessageBusInterface $eventBus,
    ) {
    }

    public function handle(CreateNoteCommand $command): string
    {
        // primitive → Value Object happens here, at the use-case boundary
        $note = Note::create(new NoteTitle($command->title), $command->body);

        $this->notes->save($note);

        $this->eventBus->dispatch(new NoteCreated(
            noteId: $note->id()->value,
            title: $note->title()->value,
        ));

        return $note->id()->value;
    }
}
