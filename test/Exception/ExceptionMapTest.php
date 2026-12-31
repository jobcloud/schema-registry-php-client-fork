<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Test\Exception;

use FlixTech\SchemaRegistryApi\Exception\AbstractSchemaRegistryException;
use FlixTech\SchemaRegistryApi\Exception\BackendDataStoreException;
use FlixTech\SchemaRegistryApi\Exception\ExceptionMap;
use FlixTech\SchemaRegistryApi\Exception\IncompatibleAvroSchemaException;
use FlixTech\SchemaRegistryApi\Exception\InvalidAvroSchemaException;
use FlixTech\SchemaRegistryApi\Exception\InvalidCompatibilityLevelException;
use FlixTech\SchemaRegistryApi\Exception\InvalidVersionException;
use FlixTech\SchemaRegistryApi\Exception\MasterProxyException;
use FlixTech\SchemaRegistryApi\Exception\OperationTimedOutException;
use FlixTech\SchemaRegistryApi\Exception\SchemaNotFoundException;
use FlixTech\SchemaRegistryApi\Exception\SchemaRegistryException;
use FlixTech\SchemaRegistryApi\Exception\SubjectNotFoundException;
use FlixTech\SchemaRegistryApi\Exception\VersionNotFoundException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\ResponseException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(ExceptionMap::class)]
#[CoversClass(AbstractSchemaRegistryException::class)]
class ExceptionMapTest extends TestCase
{
    public function testItShouldHandleInvalidAvroSchemaCode(): void
    {
        $this->assertSchemaRegistryException(
            InvalidAvroSchemaException::class,
            'Invalid Avro schema',
            42201,
            ExceptionMap::instance()(
                $this->createRequestException(
                    '422 Unprocessable Entity',
                    new Request('GET', '/'),
                    new Response(
                        422,
                        ['Content-Type' => 'application/vnd.schemaregistry.v1+json'],
                        '{"error_code":42201,"message": "Invalid Avro schema"}',
                    ),
                ),
            ),
        );
    }

    public function testItShouldHandleIncompatibleAvroSchemaCode(): void
    {
        $this->assertSchemaRegistryException(
            IncompatibleAvroSchemaException::class,
            'Incompatible Avro schema',
            409,
            ExceptionMap::instance()(
                $this->createRequestException(
                    '409 Conflict',
                    new Request('GET', '/'),
                    new Response(
                        409,
                        ['Content-Type' => 'application/vnd.schemaregistry.v1+json'],
                        '{"error_code":409,"message": "Incompatible Avro schema"}',
                    ),
                ),
            ),
        );
    }

    public function testItShouldHandleTheNewerIncompatibleAvroSchemaCode(): void
    {
        $this->assertSchemaRegistryException(
            IncompatibleAvroSchemaException::class,
            'Incompatible Avro schema',
            40901,
            ExceptionMap::instance()(
                $this->createRequestException(
                    '409 Conflict',
                    new Request('GET', '/'),
                    new Response(
                        409,
                        ['Content-Type' => 'application/vnd.schemaregistry.v1+json'],
                        '{"error_code":40901,"message": "Incompatible Avro schema"}',
                    ),
                ),
            ),
        );
    }

    public function testItShouldRethrowExceptionsThatAreNotRequestExceptions(): void
    {
        $exception = new ConnectException('connection refused', new Request('GET', '/'));

        $this->expectExceptionObject($exception);

        ExceptionMap::instance()($exception);
    }

    public function testItShouldHandleBackendDataStoreCode(): void
    {
        $this->assertSchemaRegistryException(
            BackendDataStoreException::class,
            'Error in the backend datastore',
            50001,
            ExceptionMap::instance()(
                $this->createRequestException(
                    '500 Internal Server Error',
                    new Request('GET', '/'),
                    new Response(
                        500,
                        ['Content-Type' => 'application/vnd.schemaregistry.v1+json'],
                        '{"error_code":50001,"message": "Error in the backend datastore"}',
                    ),
                ),
            ),
        );
    }

    public function testItShouldHandleInvalidCompatibilityLevelCode(): void
    {
        $this->assertSchemaRegistryException(
            InvalidCompatibilityLevelException::class,
            'Invalid compatibility level',
            42203,
            ExceptionMap::instance()(
                $this->createRequestException(
                    '422 Unprocessable Entity',
                    new Request('GET', '/'),
                    new Response(
                        422,
                        ['Content-Type' => 'application/vnd.schemaregistry.v1+json'],
                        '{"error_code":42203,"message": "Invalid compatibility level"}',
                    ),
                ),
            ),
        );
    }

    public function testItShouldHandleInvalidVersionCode(): void
    {
        $this->assertSchemaRegistryException(
            InvalidVersionException::class,
            'Invalid version',
            42202,
            ExceptionMap::instance()(
                $this->createRequestException(
                    '422 Unprocessable Entity',
                    new Request('GET', '/'),
                    new Response(
                        422,
                        ['Content-Type' => 'application/vnd.schemaregistry.v1+json'],
                        '{"error_code":42202,"message": "Invalid version"}',
                    ),
                ),
            ),
        );
    }

    public function testItShouldHandleMasterProxyCode(): void
    {
        $this->assertSchemaRegistryException(
            MasterProxyException::class,
            'Error while forwarding the request to the master',
            50003,
            ExceptionMap::instance()(
                $this->createRequestException(
                    '500 Internal server Error',
                    new Request('GET', '/'),
                    new Response(
                        500,
                        ['Content-Type' => 'application/vnd.schemaregistry.v1+json'],
                        '{"error_code":50003,"message": "Error while forwarding the request to the master"}',
                    ),
                ),
            ),
        );
    }

    public function testItShouldHandleOperationTimedOutCode(): void
    {
        $this->assertSchemaRegistryException(
            OperationTimedOutException::class,
            'Operation timed out',
            50002,
            ExceptionMap::instance()(
                $this->createRequestException(
                    '500 Internal server Error',
                    new Request('GET', '/'),
                    new Response(
                        500,
                        ['Content-Type' => 'application/vnd.schemaregistry.v1+json'],
                        '{"error_code":50002,"message": "Operation timed out"}',
                    ),
                ),
            ),
        );
    }

    public function testItShouldHandleSchemaNotFoundCode(): void
    {
        $this->assertSchemaRegistryException(
            SchemaNotFoundException::class,
            'Schema not found',
            40403,
            ExceptionMap::instance()(
                $this->createRequestException(
                    '404 Not Found',
                    new Request('GET', '/'),
                    new Response(
                        404,
                        ['Content-Type' => 'application/vnd.schemaregistry.v1+json'],
                        '{"error_code":40403,"message": "Schema not found"}',
                    ),
                ),
            ),
        );
    }

    public function testItShouldHandleSubjectNotFoundCode(): void
    {
        $this->assertSchemaRegistryException(
            SubjectNotFoundException::class,
            'Subject not found',
            40401,
            ExceptionMap::instance()(
                $this->createRequestException(
                    '404 Not Found',
                    new Request('GET', '/'),
                    new Response(
                        404,
                        ['Content-Type' => 'application/vnd.schemaregistry.v1+json'],
                        '{"error_code":40401,"message": "Subject not found"}',
                    ),
                ),
            ),
        );
    }

    public function testItShouldHandleVersionNotFoundCode(): void
    {
        $this->assertSchemaRegistryException(
            VersionNotFoundException::class,
            'Version not found',
            40402,
            ExceptionMap::instance()(
                $this->createRequestException(
                    '404 Not Found',
                    new Request('GET', '/'),
                    new Response(
                        404,
                        ['Content-Type' => 'application/vnd.schemaregistry.v1+json'],
                        '{"error_code":40402,"message": "Version not found"}',
                    ),
                ),
            ),
        );
    }

    public function testItShouldNotProcessExceptionsWithMissingResponse(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('RequestException has no response to inspect');
        $this->expectExceptionCode(0);

        ExceptionMap::instance()(
            $this->createRequestException(
                '404 Not Found',
                new Request('GET', '/'),
            ),
        );
    }

    public function testItWillCheckForInvalidSchemaRegistryExceptionsNotDefiningACode(): void
    {
        $this->expectException(LogicException::class);
        InvalidNewSchemaRegistryException::errorCode();
    }

    public function testItShouldNotProcessExceptionsWithMissingErrorCodes(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Invalid message body received - cannot find "error_code" field in response body',
        );

        ExceptionMap::instance()(
            $this->createRequestException(
                '404 Not Found',
                new Request('GET', '/'),
                new Response(
                    404,
                    ['Content-Type' => 'application/vnd.schemaregistry.v1+json'],
                    '{"message": "This JSON has no \'error_code\' field."}',
                ),
            ),
        );
    }

    public function testItShouldNotProcessUnknownErrorCodes(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unknown error code "99999"');

        ExceptionMap::instance()(
            $this->createRequestException(
                '404 Not Found',
                new Request('GET', '/'),
                new Response(
                    404,
                    ['Content-Type' => 'application/vnd.schemaregistry.v1+json'],
                    '{"error_code":99999,"message": "Subject not found"}',
                ),
            ),
        );
    }

    #[DataProvider('provideMalformedErrorBodies')]
    public function testItShouldRejectMalformedErrorFields(string $body, string $expectedMessage): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        ExceptionMap::instance()($this->createErrorResponseException($body));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideMalformedErrorBodies(): array
    {
        return [
            'error code is not an integer' => ['{"error_code":"40401","message":"x"}', 'is not an integer'],
            'message is missing' => ['{"error_code":40401}', 'expected to be string'],
        ];
    }

    public function testItShouldDecodeErrorBodiesUpToTheMaximumDepth(): void
    {
        $exception = ExceptionMap::instance()($this->createErrorResponseException($this->createNestedErrorBody(511)));

        self::assertInstanceOf(SubjectNotFoundException::class, $exception);
    }

    public function testItShouldRejectErrorBodiesExceedingTheMaximumDepth(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid message body received');

        ExceptionMap::instance()($this->createErrorResponseException($this->createNestedErrorBody(512)));
    }

    private function createNestedErrorBody(int $depth): string
    {
        // the surrounding object counts as one level
        $nested = str_repeat('[', $depth - 1) . str_repeat(']', $depth - 1);

        return sprintf('{"error_code":40401,"message":"Subject not found","details":%s}', $nested);
    }

    private function createErrorResponseException(string $body): RequestException
    {
        return $this->createRequestException(
            '404 Not Found',
            new Request('GET', '/'),
            new Response(404, [], $body),
        );
    }

    private function createRequestException(
        string $message,
        Request $request,
        ?Response $response = null,
    ): RequestException {
        if (null === $response) {
            return new RequestException($message, $request);
        }

        // Guzzle 8 only accepts a response in ResponseException, Guzzle 7 in RequestException.
        if (class_exists(ResponseException::class)) {
            return new ResponseException($message, $request, $response);
        }

        return new RequestException($message, $request, $response);
    }

    private function assertSchemaRegistryException(
        string $exceptionClass,
        string $expectedMessage,
        int $errorCode,
        SchemaRegistryException $exception,
    ): void {
        self::assertInstanceOf($exceptionClass, $exception);
        self::assertEquals($errorCode, $exception->getCode());
        self::assertEquals($expectedMessage, $exception->getMessage());
    }
}

class InvalidNewSchemaRegistryException extends AbstractSchemaRegistryException
{
}
