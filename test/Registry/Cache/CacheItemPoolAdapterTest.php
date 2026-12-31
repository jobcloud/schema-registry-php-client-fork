<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Test\Registry\Cache;

use FlixTech\SchemaRegistryApi\Registry\Cache\CacheItemPoolAdapter;
use FlixTech\SchemaRegistryApi\Registry\CacheAdapter;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

#[CoversClass(CacheItemPoolAdapter::class)]
class CacheItemPoolAdapterTest extends AbstractCacheAdapterTestCase
{
    protected function getAdapter(): CacheAdapter
    {
        return new CacheItemPoolAdapter(new ArrayAdapter());
    }

    #[DataProvider('provideCorruptEntries')]
    public function testItShouldRejectCorruptCacheEntries(
        string $key,
        mixed $value,
        string $method,
        array $arguments,
    ): void {
        $pool = new ArrayAdapter();
        $pool->save($pool->getItem($key)->set($value));

        $this->expectException(InvalidArgumentException::class);

        (new CacheItemPoolAdapter($pool))->{$method}(...$arguments);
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
