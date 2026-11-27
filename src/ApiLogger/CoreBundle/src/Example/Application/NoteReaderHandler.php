<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Application;

use ApiLogger\Core\Example\Application\Query\ListNotes\ListNotesHandler;
use ApiLogger\Core\Example\Application\Query\ListNotes\ListNotesQuery;
use ApiLogger\Core\Example\Contract\DTO\NoteView;
use ApiLogger\Core\Example\Contract\NoteReader;

/**
 * Implements the public READ surface. Delegates to the internal query handler, so both
 * external callers (other modules) and our own HTTP layer share one read path.
 */
final readonly class NoteReaderHandler implements NoteReader
{
    public function __construct(private ListNotesHandler $listNotes)
    {
    }

    /** @return list<NoteView> */
    public function recent(int $limit = 20): array
    {
        return ($this->listNotes)(new ListNotesQuery($limit));
    }
}
