<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Test\Schema;

use FlixTech\SchemaRegistryApi\Schema\AvroName;
use Generator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(AvroName::class)]
class AvroNameTest extends TestCase
{
    #[DataProvider('avroReferences')]
    public function testItShouldOnlyBeConstructableFromAValidAvroReference(string $fullName, bool $isValid): void
    {
        if (!$isValid) {
            $this->expectException(InvalidArgumentException::class);
        }

        $this->assertSame((string) new AvroName($fullName), $fullName);
    }

    public function testItShouldReportBlankNamesAsBlank(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('is blank');

        new AvroName('');
    }

    public static function avroReferences(): Generator
    {
        yield 'Valid root name' => ['test', true];
        yield 'Valid full name' => ['test.example', true];
        yield 'Empty full name' => ['', false];
        yield 'Invalid full name' => ['-test', false];
    }
}
