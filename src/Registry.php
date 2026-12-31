<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi;

use AvroSchema;
use FlixTech\SchemaRegistryApi\Exception\SchemaRegistryException;
use FlixTech\SchemaRegistryApi\Schema\AvroReference;
use GuzzleHttp\Promise\PromiseInterface;

/**
 * Client that talk to a schema registry over http
 *
 * See http://confluent.io/docs/current/schema-registry/docs/intro.html
 * See https://github.com/confluentinc/confluent-kafka-python
 */
interface Registry
{
    /**
     * Registers a given schema with a subject
     *
     *
     * @throws SchemaRegistryException
     */
    public function register(string $subject, AvroSchema $schema, AvroReference ...$references): int|PromiseInterface;

    /**
     * Look up the version of a schema for a given subject
     *
     * @throws SchemaRegistryException
     */
    public function schemaVersion(string $subject, AvroSchema $schema): int|PromiseInterface;

    /**
     * Fetches the latest schema of a subject
     *
     * @throws SchemaRegistryException
     */
    public function latestVersion(string $subject): AvroSchema|PromiseInterface;

    /**
     * Look up the global schema id of a schema for a given subject
     *
     * @throws SchemaRegistryException
     */
    public function schemaId(string $subject, AvroSchema $schema): int|PromiseInterface;

    /**
     * Gets an AvroSchema for a given global schema id
     *
     * @throws SchemaRegistryException
     */
    public function schemaForId(int $schemaId): AvroSchema|PromiseInterface;

    /**
     * Gets an AvroSchema for a given subject and version
     *
     * @throws SchemaRegistryException
     */
    public function schemaForSubjectAndVersion(string $subject, int $version): AvroSchema|PromiseInterface;
}
