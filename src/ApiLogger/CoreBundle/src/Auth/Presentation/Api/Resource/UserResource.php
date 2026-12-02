<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Presentation\Api\Resource;

use ApiLogger\Core\Auth\Contract\DTO\UserView;
use ApiLogger\Core\Auth\Presentation\Api\State\CurrentUserProvider;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\OpenApi\Model\Header;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use ArrayObject;
use DateTimeImmutable;

#[ApiResource(
    shortName: 'User',
    operations: [
        new NotExposed(uriTemplate: '/auth/users/{id}'),
        new Get(
            uriTemplate: '/auth/me',
            name: 'api_auth_me',
            provider: CurrentUserProvider::class,
            errors: [],
            openapi: new Operation(
                tags: ['Auth'],
                summary: 'Current user',
                description: 'The user the bearer token belongs to.',
                responses: [
                    '200' => new Response(description: 'The current user.'),
                    '401' => new Response(
                        description: 'The token is missing (`JWT Token not found.`), invalid, expired, or its user no longer exists.',
                        content: new ArrayObject(['application/vnd.api+json' => ['schema' => ['$ref' => '#/components/schemas/Error.jsonapi']]]),
                        headers: new ArrayObject(['WWW-Authenticate' => new Header(description: 'Always `Bearer`.', schema: ['type' => 'string'])]),
                    ),
                ],
            ),
        ),
    ],
)]
final readonly class UserResource
{
    public function __construct(
        #[ApiProperty(readable: false, identifier: true)]
        public int $id,
        #[ApiProperty(description: 'Lower-cased.', required: true, example: 'admin@example.com')]
        public string $email,
        #[ApiProperty(description: 'When the user was created, RFC 3339.', required: true)]
        public DateTimeImmutable $createdAt,
    ) {
    }

    public static function fromView(UserView $view): self
    {
        return new self($view->id, $view->email, $view->createdAt);
    }
}
