<?php

declare(strict_types=1);

namespace App\Modules\Example\Application;

use App\Modules\Example\Application\Command\CreateNote\CreateNoteCommand;
use App\Modules\Example\Application\Command\CreateNote\CreateNoteHandler;
use App\Modules\Example\Contract\DTO\CreateNoteInput;
use App\Modules\Example\Contract\ExampleFacade;

/**
 * Implements the public WRITE facade. Pure orchestration (no I/O), so it belongs in
 * Application — translating the public DTO into the internal command. This is the one
 * place where "outside language" meets "inside language".
 */
final readonly class ExampleFacadeHandler implements ExampleFacade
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
