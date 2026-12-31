<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Test\Registry\Cache;

use FlixTech\SchemaRegistryApi\Registry\Cache\SimpleCacheAdapter;
use FlixTech\SchemaRegistryApi\Registry\CacheAdapter;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;

#[CoversClass(SimpleCacheAdapter::class)]
class SimpleCacheAdapterTest extends AbstractCacheAdapterTestCase
{
    protected function getAdapter(): CacheAdapter
    {
        return new SimpleCacheAdapter(new Psr16Cache(new ArrayAdapter()));
    }

    public function testItShouldCastCachedSchemaIdsToInt(): void
    {
        $cache = new Psr16Cache(new ArrayAdapter());
        $cache->set('hash', '3');

        self::assertSame(3, (new SimpleCacheAdapter($cache))->getIdWithHash('hash'));
    }

    #[DataProvider('provideCorruptEntries')]
    public function testItShouldRejectCorruptCacheEntries(string $key, string $method, array $arguments): void
    {
        $cache = new Psr16Cache(new ArrayAdapter());
        $cache->set($key, 5);

        $this->expectException(InvalidArgumentException::class);

        (new SimpleCacheAdapter($cache))->{$method}(...$arguments);
    }

    /**
     * @return array<string, array{string, string, array<int, mixed>}>
     */
    public static function provideCorruptEntries(): array
    {
        return [
            'schema by id' => ['1', 'getWithId', [1]],
            'schema by subject and version' => ['test_1', 'getWithSubjectAndVersion', ['test', 1]],
        ];
    }
}
