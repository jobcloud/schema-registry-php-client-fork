<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Test\Requests;

use FlixTech\SchemaRegistryApi\Schema\AvroName;
use FlixTech\SchemaRegistryApi\Schema\AvroReference;
use Generator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function FlixTech\SchemaRegistryApi\Requests\allSubjectsRequest;
use function FlixTech\SchemaRegistryApi\Requests\allSubjectVersionsRequest;
use function FlixTech\SchemaRegistryApi\Requests\changeDefaultCompatibilityLevelRequest;
use function FlixTech\SchemaRegistryApi\Requests\changeSubjectCompatibilityLevelRequest;
use function FlixTech\SchemaRegistryApi\Requests\checkIfSubjectHasSchemaRegisteredRequest;
use function FlixTech\SchemaRegistryApi\Requests\checkSchemaCompatibilityAgainstVersionRequest;
use function FlixTech\SchemaRegistryApi\Requests\defaultCompatibilityLevelRequest;
use function FlixTech\SchemaRegistryApi\Requests\deleteSubjectRequest;
use function FlixTech\SchemaRegistryApi\Requests\deleteSubjectVersionRequest;
use function FlixTech\SchemaRegistryApi\Requests\prepareCompatibilityLevelForTransport;
use function FlixTech\SchemaRegistryApi\Requests\prepareJsonSchemaForTransfer;
use function FlixTech\SchemaRegistryApi\Requests\registerNewSchemaVersionWithSubjectRequest;
use function FlixTech\SchemaRegistryApi\Requests\schemaRequest;
use function FlixTech\SchemaRegistryApi\Requests\singleSubjectVersionRequest;
use function FlixTech\SchemaRegistryApi\Requests\subjectCompatibilityLevelRequest;
use function FlixTech\SchemaRegistryApi\Requests\validateCompatibilityLevel;
use function FlixTech\SchemaRegistryApi\Requests\validateSchemaId;
use function FlixTech\SchemaRegistryApi\Requests\validateSchemaStringAsJson;
use function FlixTech\SchemaRegistryApi\Requests\validateVersionId;

use const FlixTech\SchemaRegistryApi\Constants\ACCEPT_HEADER;
use const FlixTech\SchemaRegistryApi\Constants\ACCEPT_HEADER_KEY;
use const FlixTech\SchemaRegistryApi\Constants\COMPATIBILITY_BACKWARD;
use const FlixTech\SchemaRegistryApi\Constants\COMPATIBILITY_BACKWARD_TRANSITIVE;
use const FlixTech\SchemaRegistryApi\Constants\COMPATIBILITY_FORWARD;
use const FlixTech\SchemaRegistryApi\Constants\COMPATIBILITY_FORWARD_TRANSITIVE;
use const FlixTech\SchemaRegistryApi\Constants\COMPATIBILITY_FULL;
use const FlixTech\SchemaRegistryApi\Constants\COMPATIBILITY_FULL_TRANSITIVE;
use const FlixTech\SchemaRegistryApi\Constants\COMPATIBILITY_NONE;
use const FlixTech\SchemaRegistryApi\Constants\CONTENT_TYPE_HEADER;
use const FlixTech\SchemaRegistryApi\Constants\CONTENT_TYPE_HEADER_KEY;
use const FlixTech\SchemaRegistryApi\Constants\VERSION_LATEST;

#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\allSubjectsRequest')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\allSubjectVersionsRequest')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\changeDefaultCompatibilityLevelRequest')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\changeSubjectCompatibilityLevelRequest')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\checkIfSubjectHasSchemaRegisteredRequest')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\checkSchemaCompatibilityAgainstVersionRequest')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\defaultCompatibilityLevelRequest')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\deleteSubjectRequest')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\deleteSubjectVersionRequest')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\prepareCompatibilityLevelForTransport')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\prepareJsonSchemaForTransfer')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\registerNewSchemaVersionWithSubjectRequest')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\schemaRequest')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\singleSubjectVersionRequest')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\subjectCompatibilityLevelRequest')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\validateCompatibilityLevel')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\validateSchemaId')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\validateSchemaStringAsJson')]
#[CoversFunction('FlixTech\SchemaRegistryApi\Requests\validateVersionId')]
class FunctionsTest extends TestCase
{
    public function testItShouldProduceARequestToGetAllSubjects(): void
    {
        $request = allSubjectsRequest();

        self::assertEquals('GET', $request->getMethod());
        self::assertEquals('subjects', $request->getUri());
        self::assertEquals(ACCEPT_HEADER[ACCEPT_HEADER_KEY], $request->getHeader(ACCEPT_HEADER_KEY)[0]);
    }

    public function testItShouldProduceARequestToGetAllSubjectVersions(): void
    {
        $request = allSubjectVersionsRequest('test');

        self::assertEquals('GET', $request->getMethod());
        self::assertEquals('subjects/test/versions', $request->getUri());
        self::assertEquals(ACCEPT_HEADER[ACCEPT_HEADER_KEY], $request->getHeader(ACCEPT_HEADER_KEY)[0]);
    }

    public function testItShouldProduceARequestToGetASpecificSubjectVersion(): void
    {
        $request = singleSubjectVersionRequest('test', '3');

        self::assertEquals('GET', $request->getMethod());
        self::assertEquals('subjects/test/versions/3', $request->getUri());
        self::assertEquals(ACCEPT_HEADER[ACCEPT_HEADER_KEY], $request->getHeader(ACCEPT_HEADER_KEY)[0]);
    }

    /**
     * @param AvroReference[] $references
     */
    #[DataProvider('dataForRegisteringSchemas')]
    public function testItShouldProduceARequestToRegisterANewSchemaVersion(
        string $initialSchema,
        string $finalSchema,
        array $references,
    ): void {
        $request = registerNewSchemaVersionWithSubjectRequest($initialSchema, 'test', ...$references);

        self::assertEquals('POST', $request->getMethod());
        self::assertEquals('subjects/test/versions', $request->getUri());
        self::assertEquals(ACCEPT_HEADER[ACCEPT_HEADER_KEY], $request->getHeader(ACCEPT_HEADER_KEY)[0]);
        self::assertEquals(
            CONTENT_TYPE_HEADER[CONTENT_TYPE_HEADER_KEY],
            $request->getHeader(CONTENT_TYPE_HEADER_KEY)[0],
        );
        self::assertJsonStringEqualsJsonString($finalSchema, $request->getBody()->getContents());
    }

    public static function dataForRegisteringSchemas(): Generator
    {
        yield 'Schema without schema key' => [
            '{"type":"string"}',
            '{"schema":"{\"type\":\"string\"}"}',
            [],
        ];

        yield 'Schema without schema key and references' => [
            '{"type":"string"}',
            /** @lang JSON */ <<<JSON
                {
                  "schema": "{\"type\":\"string\"}",
                  "references": [
                    {
                      "name": "test.example.MyRecord",
                      "subject": "ref-subject",
                      "version": 12
                    },
                    {
                      "name": "test.example.AnotherRecord",
                      "subject": "another-subject",
                      "version": "latest"
                    }
                  ]
                }
                JSON,
            [
                new AvroReference(new AvroName('test.example.MyRecord'), 'ref-subject', 12),
                new AvroReference(new AvroName('test.example.AnotherRecord'), 'another-subject', 'latest'),
            ],
        ];
    }

    public function testItShouldProduceARequestToCheckSchemaCompatibilityAgainstASubjectVersion(): void
    {
        $request = checkSchemaCompatibilityAgainstVersionRequest(
            '{"type":"test"}',
            'test',
            VERSION_LATEST,
        );

        self::assertEquals('POST', $request->getMethod());
        self::assertEquals('compatibility/subjects/test/versions/latest', $request->getUri());
        self::assertEquals('{"schema":"{\"type\":\"test\"}"}', $request->getBody()->getContents());
        self::assertEquals(ACCEPT_HEADER[ACCEPT_HEADER_KEY], $request->getHeader(ACCEPT_HEADER_KEY)[0]);
        self::assertEquals(
            CONTENT_TYPE_HEADER[CONTENT_TYPE_HEADER_KEY],
            $request->getHeader(CONTENT_TYPE_HEADER_KEY)[0],
        );
    }

    public function testItShouldProduceARequestToCheckIfASubjectAlreadyHasASchema(): void
    {
        $request = checkIfSubjectHasSchemaRegisteredRequest('test', '{"type":"test"}');

        self::assertEquals('POST', $request->getMethod());
        self::assertEquals('subjects/test', $request->getUri());
        self::assertEquals('{"schema":"{\"type\":\"test\"}"}', $request->getBody()->getContents());
        self::assertEquals(ACCEPT_HEADER[ACCEPT_HEADER_KEY], $request->getHeader(ACCEPT_HEADER_KEY)[0]);
        self::assertEquals(
            CONTENT_TYPE_HEADER[CONTENT_TYPE_HEADER_KEY],
            $request->getHeader(CONTENT_TYPE_HEADER_KEY)[0],
        );
    }

    public function testItShouldProduceARequestToGetASpecificSchemaById(): void
    {
        $request = schemaRequest('3');

        self::assertEquals('GET', $request->getMethod());
        self::assertEquals('schemas/ids/3', $request->getUri());
        self::assertEquals(ACCEPT_HEADER[ACCEPT_HEADER_KEY], $request->getHeader(ACCEPT_HEADER_KEY)[0]);
    }

    public function testItShouldProduceARequestToGetTheGlobalCompatibilityLevel(): void
    {
        $request = defaultCompatibilityLevelRequest();

        self::assertEquals('GET', $request->getMethod());
        self::assertEquals('config', $request->getUri());
        self::assertEquals(ACCEPT_HEADER[ACCEPT_HEADER_KEY], $request->getHeader(ACCEPT_HEADER_KEY)[0]);
    }

    public function testItShouldProduceARequestToChangeTheGlobalCompatibilityLevel(): void
    {
        $request = changeDefaultCompatibilityLevelRequest(COMPATIBILITY_FULL);

        self::assertEquals('PUT', $request->getMethod());
        self::assertEquals('config', $request->getUri());
        self::assertEquals('{"compatibility":"FULL"}', $request->getBody()->getContents());
        self::assertEquals(ACCEPT_HEADER[ACCEPT_HEADER_KEY], $request->getHeader(ACCEPT_HEADER_KEY)[0]);
    }

    public function testItShouldProduceARequestToGetTheSubjectCompatibilityLevel(): void
    {
        $request = subjectCompatibilityLevelRequest('test');

        self::assertEquals('GET', $request->getMethod());
        self::assertEquals('config/test', $request->getUri());
        self::assertEquals(ACCEPT_HEADER[ACCEPT_HEADER_KEY], $request->getHeader(ACCEPT_HEADER_KEY)[0]);
    }

    public function testItShouldProduceARequestToChangeTheSubjectCompatibilityLevel(): void
    {
        $request = changeSubjectCompatibilityLevelRequest('test', COMPATIBILITY_FORWARD);

        self::assertEquals('PUT', $request->getMethod());
        self::assertEquals('config/test', $request->getUri());
        self::assertEquals('{"compatibility":"FORWARD"}', $request->getBody()->getContents());
        self::assertEquals(ACCEPT_HEADER[ACCEPT_HEADER_KEY], $request->getHeader(ACCEPT_HEADER_KEY)[0]);
    }

    public function testItShouldValidateAJSONSchemaString(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$schema must be a valid JSON string');

        self::assertJsonStringEqualsJsonString('{"type":"test"}', validateSchemaStringAsJson('{"type":"test"}'));

        validateSchemaStringAsJson('INVALID');
    }

    public function testItShouldPrepareAJSONSchemaForTransfer(): void
    {
        self::assertJsonStringEqualsJsonString(
            '{"schema":"{\"type\":\"string\"}"}',
            prepareJsonSchemaForTransfer('{"type":"string"}'),
        );
    }

    public function testItShouldValidateACompatibilityLevelString(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            '$level must be one of NONE, BACKWARD, BACKWARD_TRANSITIVE, FORWARD, FORWARD_TRANSITIVE, FULL, FULL_TRANSITIVE',
        );

        self::assertEquals(
            COMPATIBILITY_NONE,
            validateCompatibilityLevel(COMPATIBILITY_NONE),
        );
        self::assertEquals(
            COMPATIBILITY_FULL,
            validateCompatibilityLevel(COMPATIBILITY_FULL),
        );
        self::assertEquals(
            COMPATIBILITY_FULL_TRANSITIVE,
            validateCompatibilityLevel(COMPATIBILITY_FULL_TRANSITIVE),
        );
        self::assertEquals(
            COMPATIBILITY_BACKWARD,
            validateCompatibilityLevel(COMPATIBILITY_BACKWARD),
        );
        self::assertEquals(
            COMPATIBILITY_BACKWARD_TRANSITIVE,
            validateCompatibilityLevel(COMPATIBILITY_BACKWARD_TRANSITIVE),
        );
        self::assertEquals(
            COMPATIBILITY_FORWARD,
            validateCompatibilityLevel(COMPATIBILITY_FORWARD),
        );
        self::assertEquals(
            COMPATIBILITY_FORWARD_TRANSITIVE,
            validateCompatibilityLevel(COMPATIBILITY_FORWARD_TRANSITIVE),
        );

        validateCompatibilityLevel('INVALID');
    }

    public function testItShouldPrepareCompatibilityStringForTransport(): void
    {
        self::assertEquals(
            '{"compatibility":"NONE"}',
            prepareCompatibilityLevelForTransport(COMPATIBILITY_NONE),
        );
        self::assertEquals(
            '{"compatibility":"BACKWARD"}',
            prepareCompatibilityLevelForTransport(COMPATIBILITY_BACKWARD),
        );
        self::assertEquals(
            '{"compatibility":"BACKWARD_TRANSITIVE"}',
            prepareCompatibilityLevelForTransport(COMPATIBILITY_BACKWARD_TRANSITIVE),
        );
        self::assertEquals(
            '{"compatibility":"FORWARD"}',
            prepareCompatibilityLevelForTransport(COMPATIBILITY_FORWARD),
        );
        self::assertEquals(
            '{"compatibility":"FORWARD_TRANSITIVE"}',
            prepareCompatibilityLevelForTransport(COMPATIBILITY_FORWARD_TRANSITIVE),
        );
        self::assertEquals(
            '{"compatibility":"FULL"}',
            prepareCompatibilityLevelForTransport(COMPATIBILITY_FULL),
        );
        self::assertEquals(
            '{"compatibility":"FULL_TRANSITIVE"}',
            prepareCompatibilityLevelForTransport(COMPATIBILITY_FULL_TRANSITIVE),
        );
    }

    public function testItShouldValidateVersionIdType(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$versionId must be an integer of type int or string');

        validateVersionId([3]);
    }

    public function testItShouldValidateVersionIdOverflow(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$versionId must be between 1 and 2^31 - 1');

        validateVersionId(2 ** 31);
    }

    public function testItShouldValidateVersionIdLessThanOne(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$versionId must be between 1 and 2^31 - 1');

        validateVersionId(0);
    }

    public function testItShouldValidateValidVersionId(): void
    {
        self::assertSame(VERSION_LATEST, validateVersionId(VERSION_LATEST));
        self::assertSame('3', validateVersionId(3));
        self::assertSame('3', validateVersionId('3'));
    }

    public function testItShouldValidateValidSchemaIds(): void
    {
        self::assertSame('3', validateSchemaId(3));
        self::assertSame('3', validateSchemaId('3'));
    }

    public function testItShouldProduceAValidSubjectDeletionRequest(): void
    {
        $request = deleteSubjectRequest('test');

        self::assertEquals('DELETE', $request->getMethod());
        self::assertEquals('subjects/test', $request->getUri());
        self::assertEquals(ACCEPT_HEADER[ACCEPT_HEADER_KEY], $request->getHeader(ACCEPT_HEADER_KEY)[0]);
    }

    public function testItShouldProduceAValidSubjectVersionDeletionRequest(): void
    {
        $request = deleteSubjectVersionRequest('test', VERSION_LATEST);

        self::assertEquals('DELETE', $request->getMethod());
        self::assertEquals('subjects/test/versions/latest', $request->getUri());
        self::assertEquals(ACCEPT_HEADER[ACCEPT_HEADER_KEY], $request->getHeader(ACCEPT_HEADER_KEY)[0]);

        $request = deleteSubjectVersionRequest('test', '5');

        self::assertEquals('DELETE', $request->getMethod());
        self::assertEquals('subjects/test/versions/5', $request->getUri());
        self::assertEquals(ACCEPT_HEADER[ACCEPT_HEADER_KEY], $request->getHeader(ACCEPT_HEADER_KEY)[0]);
    }
}
