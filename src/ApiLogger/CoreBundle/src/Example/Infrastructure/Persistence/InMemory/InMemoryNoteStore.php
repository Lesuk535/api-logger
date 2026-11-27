<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Infrastructure\Persistence\InMemory;

use ApiLogger\Core\Example\Application\Query\NoteReadRepositoryInterface;
use ApiLogger\Core\Example\Contract\DTO\NoteView;
use ApiLogger\Core\Example\Domain\Entity\Note;
use ApiLogger\Core\Example\Domain\Repository\NoteRepositoryInterface;
use DateTimeInterface;

/**
 * One adapter satisfying BOTH ports (write + read) over a shared in-memory store.
 * In production these are usually separate: a Doctrine write repository hydrating
 * aggregates, and a read repository running plain SQL straight into NoteView.
 * Swapping this for those requires NO change in Domain/Application.
 */
final class InMemoryNoteStore implements NoteRepositoryInterface, NoteReadRepositoryInterface
{
    /** @var list<Note> */
    private array $notes = [];

    public function save(Note $note): void
    {
        $this->notes[] = $note;
    }

    /** @return list<NoteView> */
    public function listRecent(int $limit): array
    {
        $recent = array_reverse($this->notes); // newest first

        return array_map(
            static fn (Note $note): NoteView => new NoteView(
                id: $note->id()->value,
                title: $note->title()->value,
                body: $note->body(),
                createdAt: $note->createdAt()->format(DateTimeInterface::ATOM),
            ),
            \array_slice($recent, 0, max(0, $limit)),
        );
    }
}
