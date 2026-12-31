<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Test\Registry;

use AvroSchema;
use AvroSchemaParseException;
use FlixTech\SchemaRegistryApi\AsynchronousRegistry;
use FlixTech\SchemaRegistryApi\Exception\SchemaRegistryException;
use FlixTech\SchemaRegistryApi\Registry\BlockingRegistry;
use FlixTech\SchemaRegistryApi\SynchronousRegistry;
use GuzzleHttp\Promise\FulfilledPromise;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(BlockingRegistry::class)]
class BlockingRegistryTest extends TestCase
{
    /**
     * @var AsynchronousRegistry|MockObject
     */
    private $asyncRegistry;

    /**
     * @var SynchronousRegistry
     */
    private $blockingRegistry;

    protected function setUp(): void
    {
        $this->asyncRegistry = $this->createMock(AsynchronousRegistry::class);
        $this->blockingRegistry = new BlockingRegistry($this->asyncRegistry);
    }

    /**
     * @throws SchemaRegistryException
     * @throws AvroSchemaParseException
     */
    public function testItShouldRegisterSchema(): void
    {
        $schema = AvroSchema::parse('{"type": "string"}');

        $this->asyncRegistry
            ->expects(self::once())
            ->method('register')
            ->with('test', $schema)
            ->willReturn(new FulfilledPromise(2));

        self::assertEquals(2, $this->blockingRegistry->register('test', $schema));
    }

    /**
     * @throws SchemaRegistryException
     * @throws AvroSchemaParseException
     */
    public function testItCanGetTheSchemaIdForASchemaAndSubject(): void
    {
        $schema = AvroSchema::parse('{"type": "string"}');

        $this->asyncRegistry
            ->expects(self::once())
            ->method('schemaId')
            ->with('test', $schema)
            ->willReturn(new FulfilledPromise(2));

        self::assertEquals(2, $this->blockingRegistry->schemaId('test', $schema));
    }

    /**
     * @throws SchemaRegistryException
     * @throws AvroSchemaParseException
     */
    public function testItCanGetASchemaForId(): void
    {
        $schema = AvroSchema::parse('{"type": "string"}');

        $this->asyncRegistry
            ->expects(self::once())
            ->method('schemaForId')
            ->with(2)
            ->willReturn(new FulfilledPromise($schema));

        self::assertEquals($schema, $this->blockingRegistry->schemaForId(2));
    }

    /**
     * @throws SchemaRegistryException
     * @throws AvroSchemaParseException
     */
    public function testItCanGetASchemaForSubjectAndVersion(): void
    {
        $schema = AvroSchema::parse('{"type": "string"}');

        $this->asyncRegistry
            ->expects(self::once())
            ->method('schemaForSubjectAndVersion')
            ->with('test', 3)
            ->willReturn(new FulfilledPromise($schema));

        self::assertEquals($schema, $this->blockingRegistry->schemaForSubjectAndVersion('test', 3));
    }

    /**
     * @throws SchemaRegistryException
     * @throws AvroSchemaParseException
     */
    public function testItCanGetTheSchemaVersion(): void
    {
        $schema = AvroSchema::parse('{"type": "string"}');

        $this->asyncRegistry
            ->expects(self::once())
            ->method('schemaVersion')
            ->with('test', $schema)
            ->willReturn(new FulfilledPromise(4));

        self::assertEquals(4, $this->blockingRegistry->schemaVersion('test', $schema));
    }

    /**
     * @throws SchemaRegistryException
     * @throws AvroSchemaParseException
     */
    public function testItCanGetTheLatestVersion(): void
    {
        $schema = AvroSchema::parse('{"type": "string"}');

        $this->asyncRegistry
            ->expects(self::once())
            ->method('latestVersion')
            ->with('test')
            ->willReturn(new FulfilledPromise($schema));

        self::assertEquals($schema, $this->blockingRegistry->latestVersion('test'));
    }

    #[DataProvider('provideWronglyTypedPromiseValues')]
    public function testItShouldRejectPromiseValuesOfTheWrongType(string $method, array $arguments): void
    {
        $this->asyncRegistry
            ->expects(self::once())
            ->method($method)
            ->willReturn(new FulfilledPromise('not the expected type'));

        $this->expectException(InvalidArgumentException::class);

        $this->blockingRegistry->{$method}(...$arguments);
    }

    /**
     * @return array<string, array{string, array<int, mixed>}>
     */
    public static function provideWronglyTypedPromiseValues(): array
    {
        return [
            'integer result' => ['schemaId', ['test', AvroSchema::parse('{"type": "string"}')]],
            'schema result' => ['schemaForId', [1]],
        ];
    }

    /**
     * @throws SchemaRegistryException
     * @throws AvroSchemaParseException
     */
    public function testItThrowsExceptionsFromPromises(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('I was thrown in a test');

        $schema = AvroSchema::parse('{"type": "string"}');

        $this->asyncRegistry
            ->expects(self::once())
            ->method('register')
            ->willReturn(new FulfilledPromise(new RuntimeException('I was thrown in a test')));

        $this->blockingRegistry->register('test', $schema);
    }
}
