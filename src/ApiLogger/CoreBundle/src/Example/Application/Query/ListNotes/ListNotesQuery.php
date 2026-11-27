<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Application\Query\ListNotes;

/**
 * Read query (a question, not a command). Carries only the criteria needed to read.
 */
final readonly class ListNotesQuery
{
    public function __construct(public int $limit = 20)
    {
    }
}
