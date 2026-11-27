<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Contract;

use ApiLogger\Core\Example\Contract\DTO\CreateNoteInput;

/**
 * Public WRITE surface (synchronous). Other modules inject this to create a note
 * and get a result back now. Implemented in Application (pure orchestration).
 *
 * Kept separate from the read surface (NoteReader) — CQRS at the module boundary.
 */
interface NoteWriter
{
    /** @return string the new note id */
    public function create(CreateNoteInput $input): string;
}
