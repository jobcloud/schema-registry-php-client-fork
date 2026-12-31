<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Test\Registry\Cache;

use FlixTech\SchemaRegistryApi\Registry\Cache\AvroObjectCacheAdapter;
use FlixTech\SchemaRegistryApi\Registry\CacheAdapter;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(AvroObjectCacheAdapter::class)]
class AvroObjectCacheAdapterTest extends AbstractCacheAdapterTestCase
{
    protected function getAdapter(): CacheAdapter
    {
        return new AvroObjectCacheAdapter();
    }
}
