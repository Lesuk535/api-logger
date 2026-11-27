<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Domain\Entity;

use ApiLogger\Core\Example\Domain\ValueObject\NoteId;
use ApiLogger\Core\Example\Domain\ValueObject\NoteTitle;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * Pragmatic Doctrine entity (the golden mean):
 *  - mapping via attributes here (no XML-in-Infrastructure ceremony);
 *  - columns are plain scalars (simple Doctrine, no custom DBAL types);
 *  - but Value Objects live at the entity's API — create()/rename() take VOs and the
 *    getters return them, so an invalid id/title simply can't enter the model;
 *  - not anemic: named constructor, change via rename(), no public setters.
 */
#[ORM\Entity]
#[ORM\Table(name: 'example_notes')]
class Note
{
    #[ORM\Id]
    #[ORM\Column(length: 32)]
    private string $id;

    #[ORM\Column(length: 120)]
    private string $title;

    #[ORM\Column(type: 'text')]
    private string $body;

    #[ORM\Column]
    private DateTimeImmutable $createdAt;

    // Doctrine hydrates the scalar fields via reflection (no constructor call),
    // so the private constructor + named factory is fine.
    private function __construct(NoteId $id, NoteTitle $title, string $body, DateTimeImmutable $createdAt)
    {
        $this->id = $id->value;
        $this->title = $title->value;
        $this->body = $body;
        $this->createdAt = $createdAt;
    }

    public static function create(NoteTitle $title, string $body): self
    {
        // Id generated in the app (known before persistence — needed for events).
        return new self(NoteId::generate(), $title, $body, new DateTimeImmutable());
    }

    public function rename(NoteTitle $title): void
    {
        $this->title = $title->value;
    }

    public function id(): NoteId
    {
        return NoteId::fromString($this->id);
    }

    public function title(): NoteTitle
    {
        return new NoteTitle($this->title);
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
