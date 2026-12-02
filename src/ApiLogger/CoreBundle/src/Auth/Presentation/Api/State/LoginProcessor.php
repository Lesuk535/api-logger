<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Presentation\Api\State;

use ApiLogger\Core\Auth\Application\Command\LoginHandler;
use ApiLogger\Core\Auth\Presentation\Api\Input\LoginInput;
use ApiLogger\Core\Auth\Presentation\Api\Resource\AuthToken;
use ApiLogger\Core\Shared\Contract\Exception\RateLimited;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * @implements ProcessorInterface<LoginInput, AuthToken>
 */
final readonly class LoginProcessor implements ProcessorInterface
{
    public function __construct(
        private LoginHandler $login,
        private RequestStack $requests,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): AuthToken
    {
        $clientIp = (string) $this->requests->getCurrentRequest()?->getClientIp();

        try {
            return new AuthToken(($this->login)($data->email, $data->password, $clientIp));
        } catch (RateLimited $e) {
            throw new TooManyRequestsHttpException($e->retryAfterSeconds, $e->getMessage(), $e);
        }
    }
}
