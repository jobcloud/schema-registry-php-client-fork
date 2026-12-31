<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Exception;

class InvalidAvroSchemaException extends AbstractSchemaRegistryException
{
    public const int ERROR_CODE = 42201;
}
