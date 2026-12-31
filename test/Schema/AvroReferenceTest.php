<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Test\Schema;

use FlixTech\SchemaRegistryApi\Schema\AvroName;
use FlixTech\SchemaRegistryApi\Schema\AvroReference;
use Generator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(AvroReference::class)]
class AvroReferenceTest extends TestCase
{
    /**
     * @param string|int $version
     */
    #[DataProvider('references')]
    public function testItShouldBeConstructable(
        string $avroName,
        string $subject,
        $version,
        bool $isValid,
        ?string $expectedJson,
    ): void {
        if (!$isValid) {
            $this->expectException(InvalidArgumentException::class);
        }

        $this->assertJsonStringEqualsJsonString(
            \json_encode(new AvroReference(new AvroName($avroName), $subject, $version)),
            (string) $expectedJson,
        );
    }

    public static function references(): Generator
    {
        yield 'Valid version with latest' => [
            'test.example.MyRecord',
            'example-value',
            'latest',
            true,
            /** @lang JSON */ <<<JSON
                {
                  "name": "test.example.MyRecord",
                  "subject": "example-value",
                  "version": "latest"
                }
                JSON,
        ];

        yield 'Valid version with int' => [
            'test.example.MyRecord',
            'example-value',
            3,
            true,
            /** @lang JSON */ <<<JSON
                {
                  "name": "test.example.MyRecord",
                  "subject": "example-value",
                  "version": 3
                }
                JSON,
        ];

        yield 'Empty subject invalid' => [
            'test.example.MyRecord',
            '',
            'latest',
            false,
            null,
        ];
    }
}
