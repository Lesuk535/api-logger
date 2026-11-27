<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Contract\DTO;

/**
 * Public WRITE input for other modules calling NoteWriter::create().
 * Primitives only — callers must not know about the domain internals.
 */
final readonly class CreateNoteInput
{
    public function __construct(
        public string $title,
        public string $body,
    ) {
    }
}
