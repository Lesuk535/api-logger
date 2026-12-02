<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Domain\ValueObject;

use ApiLogger\Core\Auth\Domain\Exception\PasswordTooLong;
use ApiLogger\Core\Auth\Domain\Exception\PasswordTooShort;
use SensitiveParameter;

final readonly class PlainPassword
{
    public const int MIN_LENGTH = 8;

    public const int MAX_BYTES = 4096;

    public function __construct(#[SensitiveParameter] public string $value)
    {
        if (mb_strlen($value) < self::MIN_LENGTH) {
            throw PasswordTooShort::minimum(self::MIN_LENGTH);
        }

        if (\strlen($value) > self::MAX_BYTES) {
            throw PasswordTooLong::maximum(self::MAX_BYTES);
        }
    }
}
