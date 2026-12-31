<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Registry;

use AvroSchema;

/**
 * An adapter to easily add caching capabilities to the `CachedRegistry`
 */
interface CacheAdapter
{
    /**
     * Caches an AvroSchema with a given global schema id
     */
    public function cacheSchemaWithId(AvroSchema $schema, int $schemaId): void;

    /**
     * Caches an AvroSchema with a given subject and version
     */
    public function cacheSchemaWithSubjectAndVersion(AvroSchema $schema, string $subject, int $version): void;

    /**
     * Caches a schema id by a hash (i.e. the hash of the Avro schema string representation)
     */
    public function cacheSchemaIdByHash(int $schemaId, string $schemaHash): void;

    /**
     * Tries to fetch a cache with the global schema id.
     * Returns either the AvroSchema when found or `null` when not.
     */
    public function getWithId(int $schemaId): ?AvroSchema;

    /**
     * Tries to fetch a cached schema id with a given hash.
     * Either returns the schema id as int or `null` when none is found.
     */
    public function getIdWithHash(string $hash): ?int;

    /**
     * Tries to fetch a cache with a given subject and version.
     * Returns either the AvroSchema when found or `null` when not.
     */
    public function getWithSubjectAndVersion(string $subject, int $version): ?AvroSchema;

    /**
     * Checks if the cache engine has a cached schema for a given global schema id.
     */
    public function hasSchemaForId(int $schemaId): bool;

    /**
     * Checks if a schema id exists for the given hash
     */
    public function hasSchemaIdForHash(string $schemaHash): bool;

    /**
     * Checks if the cache engine has a cached schema for a given subject and version.
     */
    public function hasSchemaForSubjectAndVersion(string $subject, int $version): bool;
}
