<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Registry;

use AvroSchema;
use Closure;
use Exception;
use FlixTech\SchemaRegistryApi\Exception\SchemaRegistryException;
use FlixTech\SchemaRegistryApi\Registry;
use FlixTech\SchemaRegistryApi\Schema\AvroReference;
use GuzzleHttp\Promise\PromiseInterface;

use function call_user_func;

class CachedRegistry implements Registry
{
    private Registry $registry;

    private CacheAdapter $cacheAdapter;

    /**
     * @var callable(AvroSchema): string
     */
    private $hashAlgoFunc;

    /**
     * @param (callable(AvroSchema): string)|null $hashAlgoFunc
     */
    public function __construct(Registry $registry, CacheAdapter $cacheAdapter, ?callable $hashAlgoFunc = null)
    {
        $this->registry = $registry;
        $this->cacheAdapter = $cacheAdapter;

        if (!$hashAlgoFunc) {
            $hashAlgoFunc = static fn(AvroSchema $schema) => md5((string) $schema);
        }

        $this->hashAlgoFunc = $hashAlgoFunc;
    }

    /**
     * @throws Exception
     */
    public function register(string $subject, AvroSchema $schema, AvroReference ...$references): int|PromiseInterface
    {
        return $this->cacheResult(
            $this->registry->register($subject, $schema, ...$references),
            function (int $schemaId) use ($schema): void {
                $this->cacheAdapter->cacheSchemaWithId($schema, $schemaId);
                $this->cacheAdapter->cacheSchemaIdByHash($schemaId, $this->getSchemaHash($schema));
            },
        );
    }

    /**
     * @throws Exception
     */
    public function schemaVersion(string $subject, AvroSchema $schema): int|PromiseInterface
    {
        return $this->cacheResult(
            $this->registry->schemaVersion($subject, $schema),
            function (int $version) use ($schema, $subject): void {
                $this->cacheAdapter->cacheSchemaWithSubjectAndVersion($schema, $subject, $version);
            },
        );
    }

    /**
     * @throws Exception
     */
    public function schemaId(string $subject, AvroSchema $schema): int|PromiseInterface
    {
        $schemaHash = $this->getSchemaHash($schema);

        if ($this->cacheAdapter->hasSchemaIdForHash($schemaHash)) {
            $schemaId = $this->cacheAdapter->getIdWithHash($schemaHash);

            if (null !== $schemaId) {
                return $schemaId;
            }
        }

        return $this->cacheResult(
            $this->registry->schemaId($subject, $schema),
            function (int $schemaId) use ($schema, $schemaHash): void {
                $this->cacheAdapter->cacheSchemaWithId($schema, $schemaId);
                $this->cacheAdapter->cacheSchemaIdByHash($schemaId, $schemaHash);
            },
        );
    }

    /**
     * @throws Exception
     */
    public function schemaForId(int $schemaId): AvroSchema|PromiseInterface
    {
        if ($this->cacheAdapter->hasSchemaForId($schemaId)) {
            $schema = $this->cacheAdapter->getWithId($schemaId);

            if (null !== $schema) {
                return $schema;
            }
        }

        return $this->cacheResult(
            $this->registry->schemaForId($schemaId),
            function (AvroSchema $schema) use ($schemaId): void {
                $this->cacheAdapter->cacheSchemaWithId($schema, $schemaId);
                $this->cacheAdapter->cacheSchemaIdByHash($schemaId, $this->getSchemaHash($schema));
            },
        );
    }

    /**
     * @throws Exception
     */
    public function schemaForSubjectAndVersion(string $subject, int $version): AvroSchema|PromiseInterface
    {
        if ($this->cacheAdapter->hasSchemaForSubjectAndVersion($subject, $version)) {
            $schema = $this->cacheAdapter->getWithSubjectAndVersion($subject, $version);

            if (null !== $schema) {
                return $schema;
            }
        }

        return $this->cacheResult(
            $this->registry->schemaForSubjectAndVersion($subject, $version),
            function (AvroSchema $schema) use ($subject, $version): void {
                $this->cacheAdapter->cacheSchemaWithSubjectAndVersion($schema, $subject, $version);
            },
        );
    }

    /**
     * The latest version should not be cached, it might already be replaced by a newly registered 'latest' version.
     *
     * {@inheritdoc}
     */
    public function latestVersion(string $subject): AvroSchema|PromiseInterface
    {
        return $this->registry->latestVersion($subject);
    }

    /**
     * Exceptions a promise is fulfilled with are passed through without being cached.
     *
     * @template T of int|AvroSchema
     *
     * @param T|PromiseInterface $result
     *
     * @return ($result is PromiseInterface ? PromiseInterface : T)
     */
    private function cacheResult(
        int|AvroSchema|PromiseInterface $result,
        Closure $cache,
    ): int|AvroSchema|PromiseInterface {
        if ($result instanceof PromiseInterface) {
            return $result->then(static function (mixed $value) use ($cache): mixed {
                if (!$value instanceof SchemaRegistryException) {
                    $cache($value);
                }

                return $value;
            });
        }

        $cache($result);

        return $result;
    }

    private function getSchemaHash(AvroSchema $schema): string
    {
        return call_user_func($this->hashAlgoFunc, $schema);
    }
}
