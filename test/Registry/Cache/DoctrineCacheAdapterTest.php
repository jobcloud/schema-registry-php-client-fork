<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Test\Registry\Cache;

use Doctrine\Common\Cache\ArrayCache;
use FlixTech\SchemaRegistryApi\Registry\Cache\DoctrineCacheAdapter;
use FlixTech\SchemaRegistryApi\Registry\CacheAdapter;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(DoctrineCacheAdapter::class)]
class DoctrineCacheAdapterTest extends AbstractCacheAdapterTestCase
{
    protected function getAdapter(): CacheAdapter
    {
        return new DoctrineCacheAdapter(new ArrayCache());
    }

    #[DataProvider('provideCorruptEntries')]
    public function testItShouldRejectCorruptCacheEntries(
        string $key,
        mixed $value,
        string $method,
        array $arguments,
    ): void {
        $cache = new ArrayCache();
        $cache->save($key, $value);

        $this->expectException(InvalidArgumentException::class);

        (new DoctrineCacheAdapter($cache))->{$method}(...$arguments);
    }

    /**
     * @return array<string, array{string, mixed, string, array<int, mixed>}>
     */
    public static function provideCorruptEntries(): array
    {
        return [
            'schema by id' => ['1', 5, 'getWithId', [1]],
            'id by hash' => ['hash', 'not an id', 'getIdWithHash', ['hash']],
            'schema by subject and version' => ['test_1', 5, 'getWithSubjectAndVersion', ['test', 1]],
        ];
    }
}
