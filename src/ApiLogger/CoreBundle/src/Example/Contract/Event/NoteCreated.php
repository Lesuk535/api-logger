<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Contract\Event;

/**
 * Public domain event for ASYNC communication. Other modules may subscribe to it
 * (a message handler importing this class) without Example knowing they exist.
 * The event IS the contract here — no extra DTO needed. Primitives only.
 */
final readonly class NoteCreated
{
    public function __construct(
        public string $noteId,
        public string $title,
    ) {
    }
}
