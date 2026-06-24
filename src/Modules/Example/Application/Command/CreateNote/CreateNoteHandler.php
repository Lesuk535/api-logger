<?php

declare(strict_types=1);

namespace App\Modules\Example\Application\Command\CreateNote;

use App\Modules\Example\Contract\Event\NoteCreated;
use App\Modules\Example\Domain\Entity\Note;
use App\Modules\Example\Domain\Repository\NoteRepositoryInterface;
use App\Modules\Example\Domain\ValueObject\NoteId;
use App\Modules\Example\Domain\ValueObject\NoteTitle;
use DateTimeImmutable;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * WRITE use-case. Thin orchestration: build the aggregate (domain enforces invariants),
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
        $note = Note::create(
            id: NoteId::generate(),
            title: new NoteTitle($command->title),
            body: $command->body,
            createdAt: new DateTimeImmutable(),
        );

        $this->notes->save($note);

        $this->eventBus->dispatch(new NoteCreated(
            noteId: $note->id()->value,
            title: $note->title()->value,
        ));

        return $note->id()->value;
    }
}
