<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Registry\Cache;

use Assert\Assertion;
use AvroSchema;
use AvroSchemaParseException;
use Doctrine\Common\Cache\Cache;
use FlixTech\SchemaRegistryApi\Registry\CacheAdapter;

class DoctrineCacheAdapter implements CacheAdapter
{
    private Cache $doctrineCache;

    public function __construct(Cache $doctrineCache)
    {
        $this->doctrineCache = $doctrineCache;
    }

    public function cacheSchemaWithId(AvroSchema $schema, int $schemaId): void
    {
        $this->doctrineCache->save((string) $schemaId, (string) $schema);
    }

    public function cacheSchemaIdByHash(int $schemaId, string $schemaHash): void
    {
        $this->doctrineCache->save($schemaHash, $schemaId);
    }

    public function cacheSchemaWithSubjectAndVersion(AvroSchema $schema, string $subject, int $version): void
    {
        $this->doctrineCache->save(
            $this->makeKeyFromSubjectAndVersion($subject, $version),
            (string) $schema,
        );
    }

    /**
     * @throws AvroSchemaParseException
     */
    public function getWithId(int $schemaId): ?AvroSchema
    {
        /** @var mixed $rawSchema */
        $rawSchema = $this->doctrineCache->fetch((string) $schemaId);

        if (!$rawSchema) {
            return null;
        }

        Assertion::string($rawSchema);

        return AvroSchema::parse($rawSchema);
    }

    public function getIdWithHash(string $hash): ?int
    {
        /** @var mixed $schemaId */
        $schemaId = $this->doctrineCache->fetch($hash);

        if (!$schemaId) {
            return null;
        }

        Assertion::integer($schemaId);

        return $schemaId;
    }

    /**
     * @throws AvroSchemaParseException
     */
    public function getWithSubjectAndVersion(string $subject, int $version): ?AvroSchema
    {
        /** @var mixed $rawSchema */
        $rawSchema = $this->doctrineCache->fetch(
            $this->makeKeyFromSubjectAndVersion($subject, $version),
        );

        if (!$rawSchema) {
            return null;
        }

        Assertion::string($rawSchema);

        return AvroSchema::parse($rawSchema);
    }

    public function hasSchemaForId(int $schemaId): bool
    {
        return $this->doctrineCache->contains((string) $schemaId);
    }

    public function hasSchemaIdForHash(string $schemaHash): bool
    {
        return $this->doctrineCache->contains($schemaHash);
    }

    public function hasSchemaForSubjectAndVersion(string $subject, int $version): bool
    {
        return $this->doctrineCache->contains(
            $this->makeKeyFromSubjectAndVersion($subject, $version),
        );
    }

    private function makeKeyFromSubjectAndVersion(string $subject, int $version): string
    {
        return sprintf('%s_%d', $subject, $version);
    }
}
