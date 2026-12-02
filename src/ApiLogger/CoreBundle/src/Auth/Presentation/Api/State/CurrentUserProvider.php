<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Presentation\Api\State;

use ApiLogger\Core\Auth\Application\Query\GetUserHandler;
use ApiLogger\Core\Auth\Infrastructure\Security\SecurityUser;
use ApiLogger\Core\Auth\Presentation\Api\Resource\UserResource;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use LogicException;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @implements ProviderInterface<UserResource>
 */
final readonly class CurrentUserProvider implements ProviderInterface
{
    public function __construct(
        private Security $security,
        private GetUserHandler $getUser,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): UserResource
    {
        $user = $this->security->getUser();

        if (!$user instanceof SecurityUser) {
            throw new LogicException('The /auth/me operation must sit behind the JWT firewall.');
        }

        return UserResource::fromView(($this->getUser)($user->id));
    }
}
