<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Contract\DTO;

/**
 * Public READ model. The flat, stable shape other modules (and our own HTTP layer)
 * receive when querying notes. Primitives/stdlib only — never the Note entity or VOs.
 */
final readonly class NoteView
{
    public function __construct(
        public string $id,
        public string $title,
        public string $body,
        public string $createdAt, // ISO-8601 string, not the domain's DateTimeImmutable
    ) {
    }
}
