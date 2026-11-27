<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Application\Query;

use ApiLogger\Core\Example\Contract\DTO\NoteView;

/**
 * READ port. Lives in Application (not Domain): reads bypass the aggregate and are a
 * query concern, not a domain rule. Returns flat NoteView DTOs straight from storage —
 * no Note hydration. The adapter (SQL/Doctrine/in-memory) lives in Infrastructure.
 */
interface NoteReadRepositoryInterface
{
    /** @return list<NoteView> */
    public function listRecent(int $limit): array;
}
