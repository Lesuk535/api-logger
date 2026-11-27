<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Contract;

use ApiLogger\Core\Example\Contract\DTO\NoteView;

/**
 * Public READ surface (synchronous — a query always needs an answer now, so reads
 * are never events). Returns flat NoteView DTOs. Implemented in Application.
 */
interface NoteReader
{
    /** @return list<NoteView> */
    public function recent(int $limit = 20): array;
}
