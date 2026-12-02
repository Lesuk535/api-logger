<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Functional;

use ApiLogger\Core\Auth\Application\Command\CreateUserHandler;
use Monolog\Handler\TestHandler;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class ApiTestCase extends WebTestCase
{
    protected const string JSON_API = 'application/vnd.api+json';

    protected KernelBrowser $client;

    protected string $email;

    protected int $userId;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->email = 'user-'.bin2hex(random_bytes(4)).'@example.com';
        $this->userId = self::getContainer()->get(CreateUserHandler::class)($this->email, 'password1');
    }

    protected function postLogin(string $email, string $password): void
    {
        $this->client->request(
            'POST',
            '/api/auth/login',
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            content: json_encode(['email' => $email, 'password' => $password], \JSON_THROW_ON_ERROR),
        );
    }

    protected function token(): string
    {
        $this->postLogin($this->email, 'password1');
        self::assertResponseIsSuccessful();

        $token = $this->json()['token'] ?? null;
        self::assertIsString($token);

        return $token;
    }

    /**
     * @param array<string, mixed>|null $body
     */
    protected function jsonApi(string $method, string $uri, ?string $token, ?array $body = null): void
    {
        $server = ['HTTP_ACCEPT' => self::JSON_API];
        if (null !== $token) {
            $server['HTTP_AUTHORIZATION'] = "Bearer {$token}";
        }
        if (null !== $body) {
            $server['CONTENT_TYPE'] = self::JSON_API;
        }

        $this->client->request($method, $uri, server: $server, content: null === $body ? null : json_encode($body, \JSON_THROW_ON_ERROR));
    }

    /** @return array<string, mixed> */
    protected function json(): array
    {
        /* @var array<string, mixed> */
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> */
    protected function firstError(): array
    {
        $errors = $this->json()['errors'] ?? null;
        self::assertIsArray($errors);
        self::assertIsArray($errors[0] ?? null);

        /* @var array<string, mixed> */
        return $errors[0];
    }

    /** @return array<string, mixed> */
    protected function problem(): array
    {
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');

        return $this->json();
    }

    /** @return list<array{string, string, array<mixed>}> */
    protected function authLog(): array
    {
        $handler = self::getContainer()->get('monolog.handler.test'); // @phpstan-ignore symfonyContainer.serviceNotFound
        self::assertInstanceOf(TestHandler::class, $handler);

        $records = [];
        foreach ($handler->getRecords() as $record) {
            if ('auth' === $record->channel) {
                $records[] = [$record->level->toPsrLogLevel(), $record->message, $record->context];
            }
        }

        return $records;
    }
}
