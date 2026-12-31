<?php

declare(strict_types=1);

namespace FlixTech\SchemaRegistryApi\Schema;

use Assert\Assertion;
use JsonSerializable;
use ReturnTypeWillChange;

final class AvroReference implements JsonSerializable
{
    private AvroName $name;

    private string $subject;

    private int|string $version;

    public function __construct(AvroName $name, string $subject, int|string $version)
    {
        Assertion::notBlank($subject);
        $this->name = $name;
        $this->subject = $subject;
        $this->version = $version;
    }

    #[ReturnTypeWillChange]
    public function jsonSerialize()
    {
        return [
            'name' => (string) $this->name,
            'subject' => $this->subject,
            'version' => $this->version,
        ];
    }
}
