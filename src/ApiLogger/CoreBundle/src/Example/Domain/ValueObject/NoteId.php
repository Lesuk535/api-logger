<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Domain\ValueObject;

use InvalidArgumentException;

/**
 * Identity Value Object — generates and validates its own format, so the rest of the
 * domain never passes raw, unvalidated strings around.
 */
final readonly class NoteId
{
    private function __construct(public string $value)
    {
        if (!preg_match('/^[0-9a-f]{32}$/', $value)) {
            throw new InvalidArgumentException('NoteId must be a 32-char hex string.');
        }
    }

    public static function generate(): self
    {
        return new self(bin2hex(random_bytes(16)));
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }
}
