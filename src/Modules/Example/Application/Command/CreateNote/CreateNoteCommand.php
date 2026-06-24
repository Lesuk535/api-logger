<?php

declare(strict_types=1);

namespace App\Modules\Example\Application\Command\CreateNote;

/**
 * Internal command (intent to change state). Private to the module — the public
 * entry point is Contract\DTO\CreateNoteInput, mapped onto this in the facade.
 */
final readonly class CreateNoteCommand
{
    public function __construct(
        public string $title,
        public string $body,
    ) {
    }
}
