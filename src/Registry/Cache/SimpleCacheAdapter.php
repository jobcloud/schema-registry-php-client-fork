<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Registry\Cache;

use Assert\Assertion;
use AvroSchema;
use AvroSchemaParseException;
use FlixTech\SchemaRegistryApi\Registry\CacheAdapter;
use Psr\SimpleCache\CacheInterface;
use Symfony\Component\Cache\Exception\InvalidArgumentException;

class SimpleCacheAdapter implements CacheAdapter
{
    private CacheInterface $cache;

    public function __construct(CacheInterface $cache)
    {
        $this->cache = $cache;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function cacheSchemaWithId(AvroSchema $schema, int $schemaId): void
    {
        $this->cache->set((string) $schemaId, (string) $schema);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function cacheSchemaIdByHash(int $schemaId, string $schemaHash): void
    {
        $this->cache->set($schemaHash, $schemaId);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function cacheSchemaWithSubjectAndVersion(AvroSchema $schema, string $subject, int $version): void
    {
        $this->cache->set(
            $this->makeKeyFromSubjectAndVersion($subject, $version),
            (string) $schema,
        );
    }

    /**
     * @throws AvroSchemaParseException|InvalidArgumentException
     */
    public function getWithId(int $schemaId): ?AvroSchema
    {
        /** @var mixed $rawSchema */
        $rawSchema = $this->cache->get((string) $schemaId);

        if (null === $rawSchema) {
            return null;
        }

        Assertion::string($rawSchema);

        return AvroSchema::parse($rawSchema);
    }

    public function getIdWithHash(string $hash): ?int
    {
        /** @var mixed $rawId */
        $rawId = $this->cache->get($hash);

        if (null === $rawId) {
            return null;
        }

        return (int) $rawId;
    }

    /**
     * @throws AvroSchemaParseException|InvalidArgumentException
     */
    public function getWithSubjectAndVersion(string $subject, int $version): ?AvroSchema
    {
        /** @var mixed $rawSchema */
        $rawSchema = $this->cache->get(
            $this->makeKeyFromSubjectAndVersion($subject, $version),
        );

        if (null === $rawSchema) {
            return null;
        }

        Assertion::string($rawSchema);

        return AvroSchema::parse($rawSchema);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function hasSchemaForId(int $schemaId): bool
    {
        return null !== $this->cache->get((string) $schemaId);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function hasSchemaIdForHash(string $schemaHash): bool
    {
        return null !== $this->cache->get($schemaHash);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function hasSchemaForSubjectAndVersion(string $subject, int $version): bool
    {
        return null !== $this->cache->get(
            $this->makeKeyFromSubjectAndVersion($subject, $version),
        );
    }

    private function makeKeyFromSubjectAndVersion(string $subject, int $version): string
    {
        return sprintf('%s_%d', $subject, $version);
    }
}
