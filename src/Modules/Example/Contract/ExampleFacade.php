<?php

declare(strict_types=1);

namespace App\Modules\Example\Contract;

use App\Modules\Example\Contract\DTO\CreateNoteInput;

/**
 * Public WRITE surface (synchronous). Other modules inject this to create a note
 * and get a result back now. Implemented in Application (pure orchestration).
 *
 * Kept separate from the read surface (NoteFinder) — CQRS at the module boundary.
 */
interface ExampleFacade
{
    /** @return string the new note id */
    public function create(CreateNoteInput $input): string;
}
