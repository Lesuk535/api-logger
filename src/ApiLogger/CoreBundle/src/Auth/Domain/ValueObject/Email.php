<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Domain\ValueObject;

use ApiLogger\Core\Auth\Domain\Exception\InvalidEmail;

final readonly class Email
{
    public const int MAX_LENGTH = 180;

    public string $value;

    public function __construct(string $value)
    {
        $value = mb_strtolower(trim($value));

        if (false === filter_var($value, \FILTER_VALIDATE_EMAIL) || mb_strlen($value) > self::MAX_LENGTH) {
            throw InvalidEmail::fromValue($value);
        }

        $this->value = $value;
    }

    public static function tryFrom(string $value): ?self
    {
        try {
            return new self($value);
        } catch (InvalidEmail) {
            return null;
        }
    }
}
