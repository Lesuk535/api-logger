<?php

declare(strict_types=1);

namespace App\Modules\Example\Domain\ValueObject;

use InvalidArgumentException;

/**
 * Value Object that guards an invariant ("a title is 1..120 trimmed chars").
 * The rule lives here once, not scattered across handlers/controllers.
 */
final readonly class NoteTitle
{
    public function __construct(public string $value)
    {
        $length = mb_strlen(trim($value));

        if ($length < 1 || $length > 120) {
            throw new InvalidArgumentException('Note title must be 1..120 characters.');
        }
    }
}
