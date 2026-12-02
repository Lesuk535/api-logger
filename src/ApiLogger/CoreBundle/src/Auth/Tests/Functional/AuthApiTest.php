<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Functional;

use ApiLogger\Core\Auth\Domain\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;

final class AuthApiTest extends ApiTestCase
{
    public function testLoginReturnsTokenThatOpensMe(): void
    {
        $this->postLogin(strtoupper($this->email), 'password1');
        self::assertResponseIsSuccessful();
        $token = $this->json()['token'] ?? null;
        self::assertIsString($token);
        self::assertSame(['User created.', 'Login succeeded.'], array_column($this->authLog(), 1));

        $this->jsonApi('GET', '/api/auth/me', $token);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', self::JSON_API);
        $data = $this->json()['data'] ?? null;
        self::assertIsArray($data);
        self::assertSame([(string) $this->userId, 'User'], [$data['id'], $data['type']]);
        self::assertSame(['email' => $this->email], array_intersect_key((array) $data['attributes'], ['email' => true, '_id' => true]));
        self::assertSame([], $this->authLog());
    }

    public function testTokenOfADeletedUserIs401(): void
    {
        $token = $this->token();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $em->remove($em->find(User::class, $this->userId) ?? throw new LogicException('User is missing.'));
        $em->flush();

        $this->jsonApi('GET', '/api/auth/me', $token);

        self::assertResponseStatusCodeSame(401);
        self::assertSame('401', $this->firstError()['status']);
    }

    public function testUsersAreNotExposedBeyondMe(): void
    {
        $token = $this->token();

        $this->jsonApi('GET', "/api/auth/users/{$this->userId}", $token);
        self::assertResponseStatusCodeSame(404);

        $this->jsonApi('GET', '/api/auth/users', $token);
        self::assertResponseStatusCodeSame(404);
    }

    public function testWrongPasswordIs401(): void
    {
        $this->postLogin($this->email, 'wrong-password');

        self::assertResponseStatusCodeSame(401);
        self::assertSame([401, 'Invalid credentials.'], [$this->problem()['status'], $this->problem()['detail']]);
        self::assertSame(
            ['warning', 'Login failed.', ['email' => $this->email, 'ip' => '127.0.0.1', 'reason' => 'invalid_credentials']],
            $this->authLog()[1] ?? null,
        );
    }

    public function testUnknownUserIs401(): void
    {
        $this->postLogin('ghost-'.bin2hex(random_bytes(4)).'@example.com', 'password1');

        self::assertResponseStatusCodeSame(401);
    }

    public function testLoginIsThrottledAfterFiveFailures(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->postLogin($this->email, 'wrong-password');
            self::assertResponseStatusCodeSame(401);
        }

        $this->postLogin($this->email, 'password1');

        self::assertResponseStatusCodeSame(429);
        self::assertResponseHasHeader('Retry-After');
        self::assertStringContainsString('Too many failed login attempts', (string) $this->problem()['detail']);
    }

    public function testLoginBodyOfWrongShapeIs422PerField(): void
    {
        $this->client->request(
            'POST',
            '/api/auth/login',
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            content: json_encode(['email' => 1], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(422);
        $violations = $this->problem()['violations'] ?? null;
        self::assertIsArray($violations);
        self::assertSame(['email', 'password'], array_map(
            static fn (mixed $v): mixed => \is_array($v) ? $v['propertyPath'] ?? null : null,
            $violations,
        ));
    }

    public function testBlankCredentialsAre422PerField(): void
    {
        $this->postLogin('   ', '');

        self::assertResponseStatusCodeSame(422);
        $violations = $this->problem()['violations'] ?? null;
        self::assertIsArray($violations);
        self::assertSame(['email', 'password'], array_map(
            static fn (mixed $v): mixed => \is_array($v) ? $v['propertyPath'] ?? null : null,
            $violations,
        ));
        self::assertSame(['User created.'], array_column($this->authLog(), 1));
    }

    public function testLoginDoesNotRevealThePasswordPolicy(): void
    {
        $this->postLogin($this->email, 'short');

        self::assertResponseStatusCodeSame(401);
        self::assertSame('Invalid credentials.', $this->problem()['detail']);
    }

    public function testLoginRejectsUnknownFields(): void
    {
        $this->client->request(
            'POST',
            '/api/auth/login',
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            content: json_encode(['email' => $this->email, 'password' => 'password1', 'admin' => true], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(400);
        self::assertStringContainsString('"admin" is unknown', (string) $this->problem()['detail']);
    }

    public function testLoginAcceptsOnlyJson(): void
    {
        $this->client->request('POST', '/api/auth/login', server: ['CONTENT_TYPE' => 'text/plain'], content: 'email=a@b.c');

        self::assertResponseStatusCodeSame(415);
    }

    public function testApiRequiresTokenAndAnswersInJsonApi(): void
    {
        $this->jsonApi('GET', '/api/auth/me', null);
        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('WWW-Authenticate', 'Bearer');
        self::assertSame('JWT Token not found.', $this->firstError()['detail']);

        $this->jsonApi('GET', '/api/auth/me', 'not-a-jwt');
        self::assertResponseStatusCodeSame(401);
        self::assertSame('Invalid JWT Token.', $this->firstError()['detail']);
    }
}
