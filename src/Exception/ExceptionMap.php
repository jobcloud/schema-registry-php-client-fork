<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Exception;

use Assert\Assertion;
use Exception;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

use function array_key_exists;
use function sprintf;

final class ExceptionMap
{
    public const string UNKNOWN_ERROR_MESSAGE = 'Unknown Error';
    public const string ERROR_CODE_FIELD_NAME = 'error_code';
    public const string ERROR_MESSAGE_FIELD_NAME = 'message';

    private static ?ExceptionMap $instance = null;

    public static function instance(): ExceptionMap
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct()
    {
    }

    /**
     * Maps a RequestException to the internal SchemaRegistryException types.
     *
     *
     *
     * @throws RuntimeException
     */
    public function __invoke(GuzzleException $exception): SchemaRegistryException
    {
        if (!$exception instanceof RequestException) {
            throw $exception;
        }

        $response = $this->guardAgainstMissingResponse($exception);
        $decodedBody = $this->guardAgainstMissingErrorCode($response);
        /** @var mixed $errorCode */
        $errorCode = $decodedBody[self::ERROR_CODE_FIELD_NAME];
        /** @var mixed $errorMessage */
        $errorMessage = $decodedBody[self::ERROR_MESSAGE_FIELD_NAME] ?? null;
        Assertion::integer($errorCode);
        Assertion::string($errorMessage);

        return $this->mapErrorCodeToException($errorCode, $errorMessage);
    }

    private function guardAgainstMissingResponse(RequestException $exception): ResponseInterface
    {
        // Guzzle 8 only provides getResponse() on ResponseException
        /** @var mixed $response */
        $response = method_exists($exception, 'getResponse') ? $exception->getResponse() : null;

        if (!$response instanceof ResponseInterface) {
            throw new RuntimeException('RequestException has no response to inspect', 0, $exception);
        }

        return $response;
    }

    /**
     * @return array<mixed, mixed>
     */
    private function guardAgainstMissingErrorCode(ResponseInterface $response): array
    {
        try {
            /** @var mixed $decodedBody */
            $decodedBody = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

            if (!is_array($decodedBody) || !array_key_exists(self::ERROR_CODE_FIELD_NAME, $decodedBody)) {
                throw new RuntimeException(
                    sprintf(
                        'Invalid message body received - cannot find "error_code" field in response body "%s"',
                        (string) $response->getBody(),
                    ),
                );
            }

            return $decodedBody;
        } catch (Exception $e) {
            throw new RuntimeException(
                sprintf(
                    'Invalid message body received - cannot find "error_code" field in response body "%s"',
                    (string) $response->getBody(),
                ),
                (int) $e->getCode(),
                $e,
            );
        }
    }

    private function mapErrorCodeToException(int $errorCode, string $errorMessage): SchemaRegistryException
    {
        switch ($errorCode) {
            case IncompatibleAvroSchemaException::errorCode():
            case IncompatibleAvroSchemaException::ERROR_CODE_INCOMPATIBLE_SCHEMA:
                return new IncompatibleAvroSchemaException($errorMessage, $errorCode);

            case BackendDataStoreException::errorCode():
                return new BackendDataStoreException($errorMessage, $errorCode);

            case OperationTimedOutException::errorCode():
                return new OperationTimedOutException($errorMessage, $errorCode);

            case MasterProxyException::errorCode():
                return new MasterProxyException($errorMessage, $errorCode);

            case InvalidVersionException::errorCode():
                return new InvalidVersionException($errorMessage, $errorCode);

            case InvalidAvroSchemaException::errorCode():
                return new InvalidAvroSchemaException($errorMessage, $errorCode);

            case SchemaNotFoundException::errorCode():
                return new SchemaNotFoundException($errorMessage, $errorCode);

            case SubjectNotFoundException::errorCode():
                return new SubjectNotFoundException($errorMessage, $errorCode);

            case VersionNotFoundException::errorCode():
                return new VersionNotFoundException($errorMessage, $errorCode);

            case InvalidCompatibilityLevelException::errorCode():
                return new InvalidCompatibilityLevelException($errorMessage, $errorCode);

            default:
                throw new RuntimeException(sprintf('Unknown error code "%d"', $errorCode));
        }
    }
}
