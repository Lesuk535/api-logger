<?php

declare(strict_types=1);

namespace App\Modules\Example\Domain\Entity;

use App\Modules\Example\Domain\ValueObject\NoteId;
use App\Modules\Example\Domain\ValueObject\NoteTitle;
use DateTimeImmutable;

/**
 * Aggregate root. Created only through the create() factory, which is the single
 * place that enforces how a valid Note comes into existence. Pure PHP — no framework,
 * no Doctrine attributes (mapping, if added later, stays in Infrastructure).
 */
final class Note
{
    private function __construct(
        private readonly NoteId $id,
        private readonly NoteTitle $title,
        private readonly string $body,
        private readonly DateTimeImmutable $createdAt,
    ) {
    }

    public static function create(
        NoteId $id,
        NoteTitle $title,
        string $body,
        DateTimeImmutable $createdAt,
    ): self {
        return new self($id, $title, $body, $createdAt);
    }

    public function id(): NoteId
    {
        return $this->id;
    }

    public function title(): NoteTitle
    {
        return $this->title;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
