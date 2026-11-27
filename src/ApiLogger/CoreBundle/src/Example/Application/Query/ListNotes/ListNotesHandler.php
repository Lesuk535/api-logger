<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Application\Query\ListNotes;

use ApiLogger\Core\Example\Application\Query\NoteReadRepositoryInterface;
use ApiLogger\Core\Example\Contract\DTO\NoteView;

/**
 * READ use-case. No aggregates, no domain rules — just fetch the view models.
 * Returns Contract\NoteView directly (the public read shape); if an internal read
 * model ever diverged from the public one, this is where you'd map between them.
 */
final readonly class ListNotesHandler
{
    public function __construct(private NoteReadRepositoryInterface $reads)
    {
    }

    /** @return list<NoteView> */
    public function __invoke(ListNotesQuery $query): array
    {
        return $this->reads->listRecent($query->limit);
    }
}
