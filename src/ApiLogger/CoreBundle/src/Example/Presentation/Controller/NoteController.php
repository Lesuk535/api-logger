<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Presentation\Controller;

use ApiLogger\Core\Example\Application\Command\CreateNote\CreateNoteCommand;
use ApiLogger\Core\Example\Application\Command\CreateNote\CreateNoteHandler;
use ApiLogger\Core\Example\Application\Query\ListNotes\ListNotesHandler;
use ApiLogger\Core\Example\Application\Query\ListNotes\ListNotesQuery;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * HTTP entry point. No business logic — it only maps requests onto commands/queries
 * and shapes responses. Note the write and read paths are separate handlers (CQRS).
 */
final class NoteController
{
    #[Route('/notes', name: 'example_create_note', methods: ['POST'])]
    public function create(Request $request, CreateNoteHandler $handler): JsonResponse
    {
        /** @var array<string, mixed> $payload */
        $payload = json_decode($request->getContent() ?: '{}', true, flags: \JSON_THROW_ON_ERROR);

        $id = $handler->handle(new CreateNoteCommand(
            title: (string) ($payload['title'] ?? ''),
            body: (string) ($payload['body'] ?? ''),
        ));

        return new JsonResponse(['id' => $id], JsonResponse::HTTP_CREATED);
    }

    #[Route('/notes', name: 'example_list_notes', methods: ['GET'])]
    public function list(Request $request, ListNotesHandler $handler): JsonResponse
    {
        $views = $handler(new ListNotesQuery(
            limit: $request->query->getInt('limit', 20),
        ));

        return new JsonResponse(['notes' => $views]);
    }
}
