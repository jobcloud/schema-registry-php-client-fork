<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Registry;

use Assert\Assertion;
use AvroSchema;
use Exception;
use FlixTech\SchemaRegistryApi\AsynchronousRegistry;
use FlixTech\SchemaRegistryApi\Schema\AvroReference;
use FlixTech\SchemaRegistryApi\SynchronousRegistry;
use GuzzleHttp\Promise\PromiseInterface;
use LogicException;

class BlockingRegistry implements SynchronousRegistry
{
    private AsynchronousRegistry $asyncRegistry;

    public function __construct(AsynchronousRegistry $registry)
    {
        $this->asyncRegistry = $registry;
    }

    /**
     * @throws LogicException
     * @throws Exception
     */
    public function register(string $subject, AvroSchema $schema, AvroReference ...$references): int
    {
        return $this->waitForInt($this->asyncRegistry->register($subject, $schema, ...$references));
    }

    /**
     * @throws LogicException
     * @throws Exception
     */
    public function schemaId(string $subject, AvroSchema $schema): int
    {
        return $this->waitForInt($this->asyncRegistry->schemaId($subject, $schema));
    }

    /**
     * @throws LogicException
     * @throws Exception
     */
    public function schemaForId(int $schemaId): AvroSchema
    {
        return $this->waitForSchema($this->asyncRegistry->schemaForId($schemaId));
    }

    /**
     * @throws LogicException
     * @throws Exception
     */
    public function schemaForSubjectAndVersion(string $subject, int $version): AvroSchema
    {
        return $this->waitForSchema($this->asyncRegistry->schemaForSubjectAndVersion($subject, $version));
    }

    /**
     * @throws LogicException
     * @throws Exception
     */
    public function schemaVersion(string $subject, AvroSchema $schema): int
    {
        return $this->waitForInt($this->asyncRegistry->schemaVersion($subject, $schema));
    }

    /**
     * @throws LogicException
     * @throws Exception
     */
    public function latestVersion(string $subject): AvroSchema
    {
        return $this->waitForSchema($this->asyncRegistry->latestVersion($subject));
    }

    private function waitForInt(PromiseInterface $promise): int
    {
        /** @var mixed $value */
        $value = $this->addExceptionThrowCallableToPromise($promise)->wait();
        Assertion::integer($value);

        return $value;
    }

    private function waitForSchema(PromiseInterface $promise): AvroSchema
    {
        /** @var mixed $value */
        $value = $this->addExceptionThrowCallableToPromise($promise)->wait();
        Assertion::isInstanceOf($value, AvroSchema::class);

        return $value;
    }

    private function addExceptionThrowCallableToPromise(PromiseInterface $promise): PromiseInterface
    {
        $throwingValueFunction = static function ($value) {
            if ($value instanceof Exception) {
                throw $value;
            }

            return $value;
        };

        return $promise->then($throwingValueFunction, $throwingValueFunction);
    }
}
