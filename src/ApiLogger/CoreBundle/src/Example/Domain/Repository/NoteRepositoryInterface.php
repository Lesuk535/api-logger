<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Domain\Repository;

use ApiLogger\Core\Example\Domain\Entity\Note;

/**
 * WRITE port. Owned by the domain ("I must be able to persist a Note aggregate").
 * It says WHAT, not HOW — the adapter lives in Infrastructure.
 *
 * Note: this is the command/write side only. Reads go through a separate read port
 * (see Application\Query\NoteReadRepositoryInterface) — that is CQRS.
 */
interface NoteRepositoryInterface
{
    public function save(Note $note): void;
}
