<?php

declare(strict_types=1);

namespace ApiLogger\Core\Example\Domain\ValueObject;

use InvalidArgumentException;

/**
 * Value Object guarding an invariant ("a title is 1..120 trimmed chars"). The rule lives
 * here once; anything that accepts a NoteTitle is guaranteed a valid one.
 */
final readonly class NoteTitle
{
    public string $value;

    public function __construct(string $value)
    {
        $value = trim($value);

        if ('' === $value || mb_strlen($value) > 120) {
            throw new InvalidArgumentException('Note title must be 1..120 characters.');
        }

        $this->value = $value;
    }
}
