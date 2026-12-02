<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Presentation\Api\Resource;

use ApiLogger\Core\Auth\Presentation\Api\Input\LoginInput;
use ApiLogger\Core\Auth\Presentation\Api\State\LoginProcessor;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Header;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use ArrayObject;

#[ApiResource(
    shortName: 'AuthToken',
    operations: [
        new Post(
            uriTemplate: '/auth/login',
            status: 200,
            inputFormats: ['json' => ['application/json']],
            outputFormats: ['json' => ['application/json']],
            input: LoginInput::class,
            name: 'api_auth_login',
            processor: LoginProcessor::class,
            openapi: new Operation(
                tags: ['Auth'],
                summary: 'Log in',
                description: <<<'MD'
                    Exchanges an email and a password for a JWT. Plain JSON, not JSON:API: send
                    `Content-Type: application/json` and `Accept: application/json`; errors come as
                    Problem Details. Every failure answers the same 401, so the response never tells
                    whether the email exists. After 5 attempts per email and IP within a sliding minute
                    the endpoint answers 429 until the window passes; a successful login resets the count.
                    MD,
                responses: [
                    '200' => new Response(description: 'The token. It lives `JWT_TOKEN_TTL` seconds (8 h by default); there is no refresh token.'),
                    '400' => new Response(
                        description: 'The body is not JSON or has a field other than `email` and `password`.',
                        content: new ArrayObject(['application/problem+json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]),
                    ),
                    '401' => new Response(
                        description: 'Wrong password, or an unknown or malformed email: `Invalid credentials.`',
                        content: new ArrayObject(['application/problem+json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]),
                    ),
                    '415' => new Response(
                        description: 'The body is not `application/json`.',
                        content: new ArrayObject(['application/problem+json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]),
                    ),
                    '422' => new Response(
                        description: '`email` or `password` is missing, blank or not a string; `violations` name the fields.',
                        content: new ArrayObject(['application/problem+json' => ['schema' => [
                            'allOf' => [
                                ['$ref' => '#/components/schemas/ConstraintViolation'],
                                [
                                    'type' => 'object',
                                    'required' => ['violations'],
                                    'properties' => ['violations' => [
                                        'type' => 'array',
                                        'items' => [
                                            'type' => 'object',
                                            'required' => ['propertyPath', 'message'],
                                            'properties' => [
                                                'propertyPath' => ['type' => 'string', 'example' => 'email'],
                                                'message' => ['type' => 'string', 'example' => 'This value should not be blank.'],
                                                'code' => ['type' => 'string'],
                                            ],
                                        ],
                                    ]],
                                ],
                            ],
                        ]]]),
                    ),
                    '429' => new Response(
                        description: 'Too many attempts for this email from this IP.',
                        content: new ArrayObject(['application/problem+json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]),
                        headers: new ArrayObject(['Retry-After' => new Header(description: 'Seconds until the next attempt is allowed.', schema: ['type' => 'integer'])]),
                    ),
                ],
                security: [],
            ),
        ),
    ],
)]
final readonly class AuthToken
{
    public function __construct(
        #[ApiProperty(description: 'The JWT.', required: true, example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9.eyJ…')]
        public string $token,
    ) {
    }
}
