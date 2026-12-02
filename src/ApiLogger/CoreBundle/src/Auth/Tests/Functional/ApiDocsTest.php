<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ApiDocsTest extends WebTestCase
{
    public function testDocumentsEveryAnswerOfTheAuthEndpoints(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/docs.jsonopenapi');

        self::assertResponseIsSuccessful();
        /** @var array{paths: array<string, array<string, array{responses: array<int, array{headers?: array<string, mixed>}>, security?: list<mixed>}>>} $doc */
        $doc = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        $login = $doc['paths']['/api/auth/login']['post'];
        self::assertSame(['200', '400', '401', '415', '422', '429'], $this->statuses($login['responses']));
        self::assertArrayHasKey('Retry-After', $login['responses'][429]['headers'] ?? []);
        self::assertSame([], $login['security'] ?? null);

        $me = $doc['paths']['/api/auth/me']['get'];
        self::assertSame(['200', '401'], $this->statuses($me['responses']));
        self::assertArrayHasKey('WWW-Authenticate', $me['responses'][401]['headers'] ?? []);

        self::assertSame(['/api/auth/login', '/api/auth/me'], array_keys($doc['paths']));
    }

    public function testSchemasMatchWhatTheEndpointsReturn(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/docs.jsonopenapi');

        /** @var array{paths: array<string, array<string, array{responses: array<int, array{content: array<string, array{schema: array{allOf: list<array{required?: list<string>}>}}>}>}>>, components: array{schemas: array<string, array{required?: list<string>}>}} $doc */
        $doc = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        self::assertSame(['token'], $doc['components']['schemas']['AuthToken']['required'] ?? null);
        self::assertSame(['email', 'createdAt'], $doc['components']['schemas']['User']['required'] ?? null);

        $violation = $doc['paths']['/api/auth/login']['post']['responses'][422]['content']['application/problem+json']['schema'];
        self::assertSame(['violations'], $violation['allOf'][1]['required'] ?? null);
    }

    /**
     * @param array<int, mixed> $responses
     *
     * @return list<string>
     */
    private function statuses(array $responses): array
    {
        $statuses = array_map('strval', array_keys($responses));
        sort($statuses);

        return $statuses;
    }
}
