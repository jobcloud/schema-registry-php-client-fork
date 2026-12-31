<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi;

use AvroSchema;
use FlixTech\SchemaRegistryApi\Schema\AvroReference;
use GuzzleHttp\Promise\PromiseInterface;

interface AsynchronousRegistry extends Registry
{
    /**
     * @return PromiseInterface Either the schema id as int or a SchemaRegistryException object when fulfilled
     */
    public function register(string $subject, AvroSchema $schema, AvroReference ...$references): PromiseInterface;

    /**
     * @return PromiseInterface Either the version as int or a SchemaRegistryException object when fulfilled
     */
    public function schemaVersion(string $subject, AvroSchema $schema): PromiseInterface;

    /**
     * @return PromiseInterface Either the schema as AvroSchema or a SchemaRegistryException object when fulfilled
     */
    public function latestVersion(string $subject): PromiseInterface;

    /**
     * @return PromiseInterface Either the schema id as int or a SchemaRegistryException object when fulfilled
     */
    public function schemaId(string $subject, AvroSchema $schema): PromiseInterface;

    /**
     * @return PromiseInterface Either the schema as AvroSchema or a SchemaRegistryException object when fulfilled
     */
    public function schemaForId(int $schemaId): PromiseInterface;

    /**
     * @return PromiseInterface Either the schema as AvroSchema or a SchemaRegistryException object when fulfilled
     */
    public function schemaForSubjectAndVersion(string $subject, int $version): PromiseInterface;
}
