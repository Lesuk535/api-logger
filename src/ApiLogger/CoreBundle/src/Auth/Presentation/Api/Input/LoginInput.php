<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Presentation\Api\Input;

use ApiPlatform\Metadata\ApiProperty;
use SensitiveParameter;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class LoginInput
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[ApiProperty(description: 'Case-insensitive.', example: 'admin@example.com')]
        public string $email,

        #[Assert\NotBlank]
        #[ApiProperty(example: 'correct horse battery staple')]
        #[SensitiveParameter]
        public string $password,
    ) {
    }
}
