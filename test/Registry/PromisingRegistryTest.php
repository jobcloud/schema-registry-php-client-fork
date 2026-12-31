<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Test\Registry;

use AvroSchema;
use AvroSchemaParseException;
use Exception;
use FlixTech\SchemaRegistryApi\Exception\SchemaNotFoundException;
use FlixTech\SchemaRegistryApi\Exception\SchemaRegistryException;
use FlixTech\SchemaRegistryApi\Registry\PromisingRegistry;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

use function FlixTech\SchemaRegistryApi\Requests\checkIfSubjectHasSchemaRegisteredRequest;
use function FlixTech\SchemaRegistryApi\Requests\registerNewSchemaVersionWithSubjectRequest;
use function FlixTech\SchemaRegistryApi\Requests\schemaRequest;
use function FlixTech\SchemaRegistryApi\Requests\singleSubjectVersionRequest;
use function FlixTech\SchemaRegistryApi\Requests\validateSchemaId;
use function FlixTech\SchemaRegistryApi\Requests\validateVersionId;

use const FlixTech\SchemaRegistryApi\Constants\VERSION_LATEST;

#[CoversClass(PromisingRegistry::class)]
class PromisingRegistryTest extends TestCase
{
    /**
     * @var PromisingRegistry
     */
    private $registry;

    /**
     * @throws SchemaRegistryException
     * @throws AvroSchemaParseException
     */
    public function testItShouldRegisterSchemas(): void
    {
        $responses = [
            new Response(200, [], '{"id": 3}'),
        ];
        $subject = 'test';
        $schema = AvroSchema::parse('{"type": "string"}');
        $expectedRequest = registerNewSchemaVersionWithSubjectRequest((string) $schema, $subject);

        $container = [];
        $this->registry = new PromisingRegistry($this->clientWithMockResponses($responses, $container));

        $promise = $this->registry->register(
            $subject,
            $schema,
        );

        self::assertEquals(3, $promise->wait());
        $this->assertRequestCallable($expectedRequest)($container[0]['request']);
    }

    /**
     * @throws SchemaRegistryException
     * @throws AvroSchemaParseException
     */
    public function testItCanGetTheSchemaIdForASchemaAndSubject(): void
    {
        $responses = [
            new Response(200, [], '{"id": 2}'),
        ];
        $subject = 'test';
        $schema = AvroSchema::parse('{"type": "string"}');
        $expectedRequest = checkIfSubjectHasSchemaRegisteredRequest($subject, (string) $schema);

        $container = [];
        $this->registry = new PromisingRegistry($this->clientWithMockResponses($responses, $container));

        $promise = $this->registry->schemaId(
            $subject,
            $schema,
        );

        self::assertEquals(2, $promise->wait());
        $this->assertRequestCallable($expectedRequest)($container[0]['request']);
    }

    /**
     * @throws SchemaRegistryException
     * @throws AvroSchemaParseException
     */
    public function testItCanGetASchemaForId(): void
    {
        $responses = [
            new Response(200, [], '{"schema": "\"string\""}'),
        ];
        $schema = AvroSchema::parse('"string"');
        $expectedRequest = schemaRequest(validateSchemaId(1));

        $container = [];
        $this->registry = new PromisingRegistry($this->clientWithMockResponses($responses, $container));

        $promise =
            $this->registry->schemaForId(
                1,
            );

        self::assertEquals($schema, $promise->wait());
        $this->assertRequestCallable($expectedRequest)($container[0]['request']);
    }

    /**
     * @throws SchemaRegistryException
     * @throws AvroSchemaParseException
     */
    public function testItCanGetASchemaForSubjectAndVersion(): void
    {
        $responses = [
            new Response(200, [], '{"schema": "\"string\""}'),
        ];
        $subject = 'test';
        $version = 2;
        $schema = AvroSchema::parse('{"type": "string"}');
        $expectedRequest = singleSubjectVersionRequest($subject, validateVersionId($version));

        $container = [];
        $this->registry = new PromisingRegistry($this->clientWithMockResponses($responses, $container));

        $promise = $this->registry->schemaForSubjectAndVersion(
            $subject,
            $version,
        );

        self::assertEquals($schema, $promise->wait());
        $this->assertRequestCallable($expectedRequest)($container[0]['request']);
    }

    /**
     * @throws SchemaRegistryException
     * @throws AvroSchemaParseException
     */
    public function testItCanGetTheSchemaVersion(): void
    {
        $responses = [
            new Response(200, [], '{"version": 3}'),
        ];
        $subject = 'test';
        $schema = AvroSchema::parse('{"type": "string"}');
        $expectedRequest = checkIfSubjectHasSchemaRegisteredRequest($subject, (string) $schema);

        $container = [];
        $this->registry = new PromisingRegistry($this->clientWithMockResponses($responses, $container));

        $promise = $this->registry->schemaVersion(
            $subject,
            $schema,
        );

        self::assertEquals(3, $promise->wait());
        $this->assertRequestCallable($expectedRequest)($container[0]['request']);
    }

    /**
     * @throws SchemaRegistryException
     * @throws AvroSchemaParseException
     */
    public function testItCanGetTheLatestVersion(): void
    {
        $responses = [
            new Response(200, [], '{"schema": "\"string\""}'),
        ];

        $subject = 'test';
        $schema = AvroSchema::parse('{"type": "string"}');
        $expectedRequest = singleSubjectVersionRequest($subject, VERSION_LATEST);

        $container = [];
        $this->registry = new PromisingRegistry($this->clientWithMockResponses($responses, $container));

        $promise =
            $this->registry->latestVersion(
                $subject,
            );

        self::assertEquals($schema, $promise->wait());
        $this->assertRequestCallable($expectedRequest)($container[0]['request']);
    }

    /**
     * @throws SchemaRegistryException
     */
    public function testItWillNotThrowButPassExceptions(): void
    {
        $responses = [
            new Response(
                404,
                [],
                sprintf('{"error_code": %d, "message": "test"}', SchemaNotFoundException::ERROR_CODE),
            ),
        ];
        $this->registry = new PromisingRegistry($this->clientWithMockResponses($responses));

        /** @var Exception $exception */
        $exception = $this->registry->schemaForId(1)->wait();

        self::assertInstanceOf(SchemaNotFoundException::class, $exception);
        self::assertEquals('test', $exception->getMessage());
    }

    /**
     * @throws SchemaRegistryException
     */
    #[DataProvider('provideInvalidJsonBodies')]
    public function testItShouldFailForResponseBodiesThatAreNotJsonObjects(string $body, string $expectedMessage): void
    {
        $this->registry = new PromisingRegistry($this->clientWithMockResponses([new Response(200, [], $body)]));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->registry->schemaId('test', AvroSchema::parse('{"type": "string"}'))->wait();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideInvalidJsonBodies(): array
    {
        return [
            'json scalar' => ['"text"', 'response content ""text"" is not a valid json object'],
            'malformed json' => ['{', 'with content "{"'],
        ];
    }

    #[DataProvider('provideInvalidSchemaResponses')]
    public function testItShouldRejectInvalidSchemaResponses(string $body, string $expectedMessage): void
    {
        $registry = new PromisingRegistry($this->clientWithMockResponses([new Response(200, [], $body)]));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        $registry->schemaForId(1)->wait();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideInvalidSchemaResponses(): array
    {
        return [
            'schema is missing' => ['{"id": 1}', 'expected to be string'],
            'not a json object' => ['"text"', 'is not a valid json object - with content ""text""'],
            'too deeply nested' => [self::createNestedSchemaBody(512), 'Maximum stack depth exceeded'],
        ];
    }

    public function testItShouldDecodeResponsesUpToTheMaximumDepth(): void
    {
        $body = self::createNestedSchemaBody(511);
        $registry = new PromisingRegistry($this->clientWithMockResponses([new Response(200, [], $body)]));

        self::assertEquals(AvroSchema::parse('"string"'), $registry->schemaForId(1)->wait());
    }

    private static function createNestedSchemaBody(int $depth): string
    {
        // the surrounding object counts as one level
        $nested = str_repeat('[', $depth - 1) . str_repeat(']', $depth - 1);

        return sprintf('{"details":%s,"schema":"\"string\""}', $nested);
    }

    /**
     * @param ResponseInterface[] $responses
     */
    private function clientWithMockResponses(array $responses, array &$container = []): Client
    {
        $mockHandler = new MockHandler($responses);
        $stack = HandlerStack::create($mockHandler);
        $stack->push(Middleware::history($container));

        return new Client(['handler' => $stack]);
    }

    private function assertRequestCallable(RequestInterface $expectedRequest): callable
    {
        return function (RequestInterface $actual) use ($expectedRequest) {
            $this->assertEquals($expectedRequest->getUri(), $actual->getUri());
            //$this->assertEquals($expectedRequest->getHeaders(), $actual->getHeaders());
            $this->assertEquals($expectedRequest->getMethod(), $actual->getMethod());
            $this->assertEquals($expectedRequest->getBody()->getContents(), $actual->getBody()->getContents());

            return $actual;
        };
    }
}
