<?php

declare(strict_types=1);

namespace App\Modules\Example\Contract\DTO;

/**
 * Public WRITE input for other modules calling ExampleFacade::create().
 * Primitives only — callers must not know about the domain (NoteTitle VO, etc.).
 */
final readonly class CreateNoteInput
{
    public function __construct(
        public string $title,
        public string $body,
    ) {
    }
}
