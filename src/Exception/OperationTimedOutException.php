<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Exception;

class OperationTimedOutException extends AbstractSchemaRegistryException
{
    public const int ERROR_CODE = 50002;
}
