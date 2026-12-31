<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Test\Registry;

use AvroSchema;
use AvroSchemaParseException;
use FlixTech\SchemaRegistryApi\Exception\SchemaRegistryException;
use FlixTech\SchemaRegistryApi\Exception\SubjectNotFoundException;
use FlixTech\SchemaRegistryApi\Registry;
use FlixTech\SchemaRegistryApi\Registry\CacheAdapter;
use FlixTech\SchemaRegistryApi\Registry\CachedRegistry;
use GuzzleHttp\Promise\FulfilledPromise;
use GuzzleHttp\Promise\PromiseInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[CoversClass(CachedRegistry::class)]
#[AllowMockObjectsWithoutExpectations]
class CachedRegistryTest extends TestCase
{
    /**
     * @var Registry|MockObject
     */
    private $registryMock;

    /**
     * @var CacheAdapter|MockObject
     */
    private $cacheAdapter;

    /**
     * @var CachedRegistry
     */
    private $cachedRegistry;

    /**
     * @var string
     */
    private $subject = 'test';

    /**
     * @var AvroSchema
     */
    private $schema;

    /**
     * @var callable
     */
    private $hashFunction;

    /**
     * @throws AvroSchemaParseException
     */
    protected function setUp(): void
    {
        $this->schema = AvroSchema::parse('{"type": "string"}');
        $this->registryMock = $this->createMock(Registry::class);
        $this->cacheAdapter = $this->createMock(CacheAdapter::class);

        $this->hashFunction = static fn(AvroSchema $schema) => md5((string) $schema);

        $this->cachedRegistry = new CachedRegistry($this->registryMock, $this->cacheAdapter);
    }

    /**
     * @throws SchemaRegistryException
     * @throws SchemaRegistryException
     */
    public function testItShouldCacheFromRegisterResponses(): void
    {
        $promise = new FulfilledPromise(4);

        $this->registryMock
            ->expects(self::exactly(2))
            ->method('register')
            ->with($this->subject, $this->schema)
            ->willReturnOnConsecutiveCalls($promise, 4);

        $this->cacheAdapter
            ->expects(self::exactly(2))
            ->method('cacheSchemaWithId')
            ->with($this->schema, 4);

        $this->cacheAdapter
            ->expects(self::exactly(2))
            ->method('cacheSchemaIdByHash')
            ->with(4, call_user_func($this->hashFunction, $this->schema));

        /** @var PromiseInterface $promise */
        $promise = $this->cachedRegistry->register($this->subject, $this->schema);

        self::assertInstanceOf(PromiseInterface::class, $promise);
        self::assertEquals(4, $promise->wait());

        $schemaId = $this->cachedRegistry->register($this->subject, $this->schema);
        self::assertEquals(4, $schemaId);
    }

    /**
     * @throws SchemaRegistryException
     * @throws SchemaRegistryException
     */
    public function testItShouldCacheFromSchemaVersionResponses(): void
    {
        $promise = new FulfilledPromise(3);

        $this->registryMock
            ->expects(self::exactly(2))
            ->method('schemaVersion')
            ->with($this->subject, $this->schema)
            ->willReturnOnConsecutiveCalls($promise, 3);

        $this->cacheAdapter
            ->expects(self::exactly(2))
            ->method('cacheSchemaWithSubjectAndVersion')
            ->with($this->schema, $this->subject, 3);

        /** @var PromiseInterface $promise */
        $promise = $this->cachedRegistry->schemaVersion($this->subject, $this->schema);

        self::assertInstanceOf(PromiseInterface::class, $promise);
        self::assertEquals(3, $promise->wait());

        $version = $this->cachedRegistry->schemaVersion($this->subject, $this->schema);
        self::assertEquals(3, $version);
    }

    /**
     * @throws SchemaRegistryException
     * @throws SchemaRegistryException
     */
    public function testItShouldCacheFromSchemaIdResponses(): void
    {
        $promise = new FulfilledPromise(1);

        $this->registryMock
            ->expects(self::exactly(2))
            ->method('schemaId')
            ->with($this->subject, $this->schema)
            ->willReturnOnConsecutiveCalls($promise, 1);

        $this->cacheAdapter
            ->expects(self::exactly(2))
            ->method('cacheSchemaWithId')
            ->with($this->schema, 1);

        $this->cacheAdapter
            ->expects(self::exactly(2))
            ->method('cacheSchemaIdByHash')
            ->with(1, call_user_func($this->hashFunction, $this->schema));

        /** @var PromiseInterface $promise */
        $promise = $this->cachedRegistry->schemaId($this->subject, $this->schema);

        self::assertInstanceOf(PromiseInterface::class, $promise);
        self::assertEquals(1, $promise->wait());

        $version = $this->cachedRegistry->schemaId($this->subject, $this->schema);
        self::assertEquals(1, $version);
    }

    /**
     * @throws SchemaRegistryException
     */
    public function testItShouldReturnSchemaIdFromTheCacheForSchemaHash(): void
    {
        $this->registryMock
            ->expects(self::never())
            ->method('schemaId');

        $this->cacheAdapter
            ->expects(self::once())
            ->method('hasSchemaIdForHash')
            ->with(call_user_func($this->hashFunction, $this->schema))
            ->willReturn(true);

        $this->cacheAdapter
            ->expects(self::once())
            ->method('getIdWithHash')
            ->with(call_user_func($this->hashFunction, $this->schema))
            ->willReturn(3);

        self::assertEquals(3, $this->cachedRegistry->schemaId($this->subject, $this->schema));
    }

    /**
     * @throws SchemaRegistryException
     * @throws SchemaRegistryException
     */
    public function testItShouldCacheSchemaIdForHashIfCacheIsStale(): void
    {
        $promise = new FulfilledPromise(3);

        $this->registryMock
            ->expects(self::exactly(2))
            ->method('schemaId')
            ->with($this->subject, $this->schema)
            ->willReturnOnConsecutiveCalls($promise, 3);

        $this->cacheAdapter
            ->expects(self::exactly(2))
            ->method('hasSchemaIdForHash')
            ->with(call_user_func($this->hashFunction, $this->schema))
            ->willReturn(false);

        $this->cacheAdapter
            ->expects(self::never())
            ->method('getIdWithHash');

        /** @var PromiseInterface $promise */
        $promise = $this->cachedRegistry->schemaId($this->subject, $this->schema);

        self::assertInstanceOf(PromiseInterface::class, $promise);
        self::assertEquals(3, $promise->wait());

        $id = $this->cachedRegistry->schemaId($this->subject, $this->schema);
        self::assertEquals(3, $id);
    }

    /**
     * @throws SchemaRegistryException
     */
    public function testItShouldAcceptDifferentHashAlgoFunctions(): void
    {
        $sha1HashFunction = static fn(AvroSchema $schema) => sha1((string) $schema);

        $this->cachedRegistry = new CachedRegistry($this->registryMock, $this->cacheAdapter, $sha1HashFunction);

        $this->registryMock
            ->expects(self::never())
            ->method('schemaId');

        $this->cacheAdapter
            ->expects(self::once())
            ->method('hasSchemaIdForHash')
            ->with($sha1HashFunction($this->schema))
            ->willReturn(true);

        $this->cacheAdapter
            ->expects(self::once())
            ->method('getIdWithHash')
            ->with($sha1HashFunction($this->schema))
            ->willReturn(3);

        $this->cachedRegistry->schemaId($this->subject, $this->schema);
    }

    /**
     * @throws SchemaRegistryException
     */
    public function testItShouldReturnSchemaFromTheCacheForSchemaById(): void
    {
        $this->registryMock
            ->expects(self::never())
            ->method('schemaForId');

        $this->cacheAdapter
            ->expects(self::once())
            ->method('hasSchemaForId')
            ->with(1)
            ->willReturn(true);

        $this->cacheAdapter
            ->expects(self::once())
            ->method('getWithId')
            ->with(1)
            ->willReturn($this->schema);

        self::assertEquals($this->schema, $this->cachedRegistry->schemaForId(1));
    }

    /**
     * @throws SchemaRegistryException
     * @throws SchemaRegistryException
     */
    public function testItShouldCacheSchemaForIdResponsesIfCacheIsStale(): void
    {
        $promise = new FulfilledPromise($this->schema);

        $this->registryMock
            ->expects(self::exactly(2))
            ->method('schemaForId')
            ->with(1)
            ->willReturnOnConsecutiveCalls($promise, $this->schema);

        $this->cacheAdapter
            ->expects(self::exactly(2))
            ->method('hasSchemaForId')
            ->with(1)
            ->willReturn(false);

        $this->cacheAdapter
            ->expects(self::never())
            ->method('getWithId');

        $this->cacheAdapter
            ->expects(self::exactly(2))
            ->method('cacheSchemaWithId')
            ->with($this->schema, 1);

        $this->cacheAdapter
            ->expects(self::exactly(2))
            ->method('cacheSchemaIdByHash')
            ->with(1, call_user_func($this->hashFunction, $this->schema));

        /** @var PromiseInterface $promise */
        $promise = $this->cachedRegistry->schemaForId(1);

        self::assertInstanceOf(PromiseInterface::class, $promise);
        self::assertEquals($this->schema, $promise->wait());

        $schema = $this->cachedRegistry->schemaForId(1);
        self::assertEquals($this->schema, $schema);
    }

    /**
     * @throws SchemaRegistryException
     */
    public function testItShouldReturnSchemaFromTheCacheForSchemaBySubjectAndVersion(): void
    {
        $this->registryMock
            ->expects(self::never())
            ->method('schemaForSubjectAndVersion');

        $this->cacheAdapter
            ->expects(self::once())
            ->method('hasSchemaForSubjectAndVersion')
            ->with($this->subject, 5)
            ->willReturn(true);

        $this->cacheAdapter
            ->expects(self::once())
            ->method('getWithSubjectAndVersion')
            ->with($this->subject, 5)
            ->willReturn($this->schema);

        self::assertEquals($this->schema, $this->cachedRegistry->schemaForSubjectAndVersion($this->subject, 5));
    }

    /**
     * @throws SchemaRegistryException
     * @throws SchemaRegistryException
     */
    public function testItShouldCacheSchemaForSubjectAndVersionResponsesIfCacheIsStale(): void
    {
        $promise = new FulfilledPromise($this->schema);

        $this->registryMock
            ->expects(self::exactly(2))
            ->method('schemaForSubjectAndVersion')
            ->with($this->subject, 4)
            ->willReturnOnConsecutiveCalls($promise, $this->schema);

        $this->cacheAdapter
            ->expects(self::exactly(2))
            ->method('hasSchemaForSubjectAndVersion')
            ->with($this->subject, 4)
            ->willReturn(false);

        $this->cacheAdapter
            ->expects(self::never())
            ->method('getWithSubjectAndVersion');

        $this->cacheAdapter
            ->expects(self::exactly(2))
            ->method('cacheSchemaWithSubjectAndVersion')
            ->with($this->schema, $this->subject, 4);

        /** @var PromiseInterface $promise */
        $promise = $this->cachedRegistry->schemaForSubjectAndVersion($this->subject, 4);

        self::assertInstanceOf(PromiseInterface::class, $promise);
        self::assertEquals($this->schema, $promise->wait());

        $schema = $this->cachedRegistry->schemaForSubjectAndVersion($this->subject, 4);
        self::assertEquals($this->schema, $schema);
    }

    /**
     * @throws SchemaRegistryException
     * @throws SchemaRegistryException
     */
    public function testItShouldNotCacheLatestVersionCalls(): void
    {
        $promise = new FulfilledPromise($this->schema);

        $this->registryMock
            ->expects(self::exactly(2))
            ->method('latestVersion')
            ->with($this->subject)
            ->willReturnOnConsecutiveCalls($promise, $this->schema);

        $this->cacheAdapter
            ->expects(self::never())
            ->method('hasSchemaForSubjectAndVersion');

        $this->cacheAdapter
            ->expects(self::never())
            ->method('getWithSubjectAndVersion');

        /** @var PromiseInterface $promise */
        $promise = $this->cachedRegistry->latestVersion($this->subject);

        self::assertInstanceOf(PromiseInterface::class, $promise);
        self::assertEquals($this->schema, $promise->wait());

        self::assertEquals($this->schema, $this->cachedRegistry->latestVersion($this->subject));
    }

    /**
     * @throws SchemaRegistryException
     */
    public function testItShouldHandleExceptionsWrappedInPromisesCorrectly(): void
    {
        $subjectNotFoundException = new SubjectNotFoundException();

        $promise = new FulfilledPromise($subjectNotFoundException);

        $this->registryMock
            ->expects(self::once())
            ->method('register')
            ->with($this->subject, $this->schema)
            ->willReturn($promise);

        self::assertEquals(
            $this->cachedRegistry->register($this->subject, $this->schema)->wait(),
            $subjectNotFoundException,
        );
    }

    /**
     * @throws SchemaRegistryException
     */
    #[DataProvider('provideRegistryCalls')]
    public function testItShouldNotCacheExceptionsPassedThroughPromises(string $method, array $arguments): void
    {
        $exception = new SubjectNotFoundException('not found');

        $this->cacheAdapter->method('hasSchemaIdForHash')->willReturn(false);
        $this->cacheAdapter->method('hasSchemaForId')->willReturn(false);
        $this->cacheAdapter->method('hasSchemaForSubjectAndVersion')->willReturn(false);

        $this->registryMock
            ->expects(self::once())
            ->method($method)
            ->willReturn(new FulfilledPromise($exception));

        $this->cacheAdapter->expects(self::never())->method('cacheSchemaWithSubjectAndVersion');
        $this->cacheAdapter->expects(self::never())->method('cacheSchemaWithId');
        $this->cacheAdapter->expects(self::never())->method('cacheSchemaIdByHash');

        $result = $this->cachedRegistry->{$method}(...$arguments);

        self::assertInstanceOf(PromiseInterface::class, $result);
        self::assertSame($exception, $result->wait());
    }

    /**
     * @return array<string, array{string, array<int, mixed>}>
     */
    public static function provideRegistryCalls(): array
    {
        return [
            'schemaVersion' => ['schemaVersion', ['test', AvroSchema::parse('{"type": "string"}')]],
            'schemaId' => ['schemaId', ['test', AvroSchema::parse('{"type": "string"}')]],
            'schemaForId' => ['schemaForId', [1]],
            'schemaForSubjectAndVersion' => ['schemaForSubjectAndVersion', ['test', 1]],
        ];
    }
}
