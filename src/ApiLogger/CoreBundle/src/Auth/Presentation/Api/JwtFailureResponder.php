<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Presentation\Api;

use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationFailureEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final readonly class JwtFailureResponder
{
    #[AsEventListener(event: Events::JWT_NOT_FOUND)]
    #[AsEventListener(event: Events::JWT_INVALID)]
    #[AsEventListener(event: Events::JWT_EXPIRED)]
    public function __invoke(AuthenticationFailureEvent $event): void
    {
        $exception = $event->getException();

        $event->setResponse(new JsonResponse(
            ['errors' => [[
                'status' => (string) Response::HTTP_UNAUTHORIZED,
                'title' => 'Unauthorized',
                'detail' => strtr($exception->getMessageKey(), $exception->getMessageData()).'.',
            ]]],
            Response::HTTP_UNAUTHORIZED,
            ['Content-Type' => 'application/vnd.api+json', 'WWW-Authenticate' => 'Bearer'],
        ));
    }
}
