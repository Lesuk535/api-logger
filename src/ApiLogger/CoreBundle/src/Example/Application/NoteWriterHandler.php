<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Application;

use ApiLogger\Core\Example\Application\Command\CreateNote\CreateNoteCommand;
use ApiLogger\Core\Example\Application\Command\CreateNote\CreateNoteHandler;
use ApiLogger\Core\Example\Contract\DTO\CreateNoteInput;
use ApiLogger\Core\Example\Contract\NoteWriter;

/**
 * Implements the public WRITE surface. Pure orchestration (no I/O), so it belongs in
 * Application — translating the public DTO into the internal command. This is the one
 * place where "outside language" meets "inside language".
 */
final readonly class NoteWriterHandler implements NoteWriter
{
    public function __construct(private CreateNoteHandler $createNote)
    {
    }

    public function create(CreateNoteInput $input): string
    {
        return $this->createNote->handle(new CreateNoteCommand(
            title: $input->title,
            body: $input->body,
        ));
    }
}
