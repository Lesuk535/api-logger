<?php

declare(strict_types=1);

namespace App\Modules\Example\Application;

use App\Modules\Example\Application\Query\ListNotes\ListNotesHandler;
use App\Modules\Example\Application\Query\ListNotes\ListNotesQuery;
use App\Modules\Example\Contract\DTO\NoteView;
use App\Modules\Example\Contract\NoteFinder;

/**
 * Implements the public READ facade. Delegates to the internal query handler, so both
 * external callers (other modules) and our own HTTP layer share one read path.
 */
final readonly class NoteFinderHandler implements NoteFinder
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
