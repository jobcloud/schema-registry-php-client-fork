# Confluent Schema Registry PHP API

[![Checks](https://github.com/jobcloud/schema-registry-php-client-fork/actions/workflows/checks.yml/badge.svg?branch=master)](https://github.com/jobcloud/schema-registry-php-client-fork/actions)

A PHP 8.3+ library (tested up to PHP 8.6) to consume the Confluent Schema Registry REST API. It provides low level functions to create PSR-7
compliant requests that can be used as well as high level abstractions to ease developer experience.

#### Contents

- [Requirements](#requirements)
  - [Hard Dependencies](#hard-dependencies)
  - [Optional Dependencies](#optional-dependencies)
- [Installation](#installation)
- [Compatibility](#compatibility)
- [Usage](#usage)
  - [Asynchronous API](#asynchronous-api)
  - [Synchronous API](#synchronous-api)
  - [Caching](#caching)
  - [Low Level API](#low-level-api)
- [Testing](#testing)
  - [Unit tests, Coding standards and static analysis](#unit-tests-coding-standards-and-static-analysis)
  - [Integration tests](#integration-tests)
- [Contributing](#contributing)

## Requirements

### Hard dependencies

| Dependency | Version | Reason |
|:--- |:---:|:--- |
| **`php`** | ^8.3 | Older versions are no longer supported |
| **`guzzlehttp/guzzle`** | ^7.0 \|\| ^8.0 | Using `Request` to build PSR-7 `RequestInterface` |
| **`beberlei/assert`** | ~2.7\|~3.0 | The de-facto standard assertions library for PHP |
| **`flix-tech/avro-php`** | ^5.0 | Maintained fork of the only Avro PHP implementation: `rg/avro-php` |

### Optional dependencies

| Dependency | Version | Reason |
|:--- |:---:|:--- |
| **`doctrine/cache`** | ^1.13 | If you want to use the `DoctrineCacheAdapter` |
| **`psr/cache`** | ^1.0 | If you want to use the `CacheItemPoolAdapter` |
| **`psr/simple-cache`** | ^1.0 | If you want to use the `SimpleCacheAdapter` |

## Installation

This library is installed via [`composer`](http://getcomposer.org).

This fork is not published on Packagist. Add it as a VCS repository and require the tagged version:

```bash
composer config repositories.schema-registry-fork vcs git@github.com:jobcloud/schema-registry-php-client-fork.git
composer require "flix-tech/confluent-schema-registry-api=^9.0"
```

> **NOTE**
>
> If you are still running on a version less than `5.0.3` we recommend updating it immediately since there was a critical
> bug with the exception handling.

## Compatibility

This library follows strict semantic versioning, so you can expect any minor and patch release to be compatible, while
major version upgrades will have incompatibilities that will be released in the UPGRADE.md file.


## Usage

### Asynchronous API

[Interface declaration](src/AsynchronousRegistry.php)

#### Example `PromisingRegistry`

```php
<?php

use GuzzleHttp\Client;
use FlixTech\SchemaRegistryApi\Registry\PromisingRegistry;
use FlixTech\SchemaRegistryApi\Exception\SchemaRegistryException;

$registry = new PromisingRegistry(
    new Client(['base_uri' => 'registry.example.com'])
);

// Register a schema with a subject
$schema = AvroSchema::parse('{"type": "string"}');

// The promise will either contain a schema id as int when fulfilled,
// or a SchemaRegistryException instance when rejected.
// If the subject does not exist, it will be created implicitly
$promise = $registry->register('test-subject', $schema);

// If you want to resolve the promise, you might either get the value or an instance of a SchemaRegistryException
// It is more like an Either Monad, since returning Exceptions from rejection callbacks will throw them.
// We want to leave that decision to the user of the lib.
// TODO: Maybe return an Either Monad instead
$promise = $promise->then(
    static function ($schemaIdOrSchemaRegistryException) {
        if ($schemaIdOrSchemaRegistryException instanceof SchemaRegistryException) {
            throw $schemaIdOrSchemaRegistryException;
        }
        
        return $schemaIdOrSchemaRegistryException;
    }
);

// Resolve the promise
$schemaId = $promise->wait();

// Get a schema by schema id
$promise = $registry->schemaForId($schemaId);
// As above you could add additional callbacks to the promise
$schema = $promise->wait();

// Get the version of a schema for a given subject.
$version = $registry->schemaVersion(
    'test-subject',
    $schema
)->wait();

// You can also get a schema by subject and version
$schema = $registry->schemaForSubjectAndVersion('test-subject', $version)->wait();

// You can additionally just query for the currently latest schema within a subject.
// *NOTE*: Once you requested this it might not be the latest version anymore.
$latestSchema = $registry->latestVersion('test-subject')->wait();

// Sometimes you want to find out the global schema id for a given schema
$schemaId = $registry->schemaId('test-subject', $schema)->wait();
```

### Synchronous API

[Interface declaration](src/SynchronousRegistry.php)

#### Example `BlockingRegistry`

```php
<?php

use FlixTech\SchemaRegistryApi\Registry\BlockingRegistry;
use FlixTech\SchemaRegistryApi\Registry\PromisingRegistry;
use GuzzleHttp\Client;

$registry = new BlockingRegistry(
    new PromisingRegistry(
        new Client(['base_uri' => 'registry.example.com'])
    )
);

// What the blocking registry does is actually resolving the promises
// with `wait` and adding a throwing rejection callback.
$schema = AvroSchema::parse('{"type": "string"}');

// This will be an int, and not a promise
$schemaId = $registry->register('test-subject', $schema);
```

### Caching

There is a `CachedRegistry` that accepts a `CacheAdapter` together with a `Registry`.
It supports both async and sync APIs.

> **NOTE:**
>
> From version 4.x of this library the API for the `CacheAdapterInterface` has been changed in order to allow caching
> of schema ids by hash of a given schema.

#### Example

```php
<?php

use FlixTech\SchemaRegistryApi\Registry\BlockingRegistry;
use FlixTech\SchemaRegistryApi\Registry\PromisingRegistry;
use FlixTech\SchemaRegistryApi\Registry\CachedRegistry;
use FlixTech\SchemaRegistryApi\Registry\Cache\AvroObjectCacheAdapter;
use FlixTech\SchemaRegistryApi\Registry\Cache\DoctrineCacheAdapter;
use Doctrine\Common\Cache\ArrayCache;
use GuzzleHttp\Client;

$asyncApi = new PromisingRegistry(
    new Client(['base_uri' => 'registry.example.com'])
);

$syncApi = new BlockingRegistry($asyncApi);

$doctrineCachedSyncApi = new CachedRegistry(
    $asyncApi,
    new DoctrineCacheAdapter(
        new ArrayCache()
    )
);

// All adapters support both APIs, for async APIs additional fulfillment callbacks will be registered.
$avroObjectCachedAsyncApi = new CachedRegistry(
    $syncApi,
    new AvroObjectCacheAdapter()
);

// NEW in version 4.x, passing in custom hash functions to cache schema ids via the schema hash
// By default the following function is used internally
$defaultHashFunction = static function (AvroSchema $schema) {
   return md5((string) $schema); 
};

// You can also define your own hash callable
$sha1HashFunction = static function (AvroSchema $schema) {
   return sha1((string) $schema); 
};

// Pass the hash function as optional 3rd parameter to the CachedRegistry constructor
$avroObjectCachedAsyncApi = new CachedRegistry(
    $syncApi,
    new AvroObjectCacheAdapter(),
    $sha1HashFunction
);
```

### Low Level API

There is a low-level API that provides simple functions that return PSR-7 request objects for the different endpoints of
the registry. See [Requests/Functions](src/Requests/Functions.php) for more information.

There are also requests to use the new `DELETE` API of the schema registry.

## Testing

This library uses a `Makefile` to run the test suite and requires `docker`.

Default variables (PHP, Xdebug and Confluent versions) are defined at the top of the `Makefile` and can be overridden via environment variables.

#### Build the local docker image

```bash
make install-phars
PHP_VERSION=8.3 XDEBUG_VERSION=3.4.0 make docker
```

#### Unit tests, Coding standards and static analysis

```bash
make install-dependencies
make code-check test
```

| Target | Description |
| ------ | ----------- |
| `make install-dependencies` / `make update-dependencies` | Install or update the composer dependencies (`COMPOSER_STABILITY=--prefer-lowest\|--prefer-stable`) |
| `make code-check` | `mago` (linter, static analyzer, format check) and `php-cs-fixer` |
| `make fix-code-style` | Apply the `php-cs-fixer` and `mago` fixes |
| `make test` | Unit tests |
| `make coverage` | Unit tests with a minimum line coverage of 100% |
| `make infection-testing` | Mutation testing with a minimum MSI of 100% |

`make help` lists all targets.

#### Integration tests

This library uses a `docker compose` configuration to fire up a schema registry for integration testing, hence
`docker compose` (Compose V2) is required to run those tests.

##### The platform can be controlled with the following environment variables

```
CONFLUENT_VERSION=7.5.0
CONFLUENT_NETWORK_SUBNET=172.68.0.0/24
SCHEMA_REGISTRY_IPV4=172.68.0.103
KAFKA_BROKER_IPV4=172.68.0.102
ZOOKEEPER_IPV4=172.68.0.101
```

##### Building the confluent platform with a specific version and run the integration tests

```bash
CONFLUENT_VERSION=7.5.0 make platform
make test-integration
make clean
```

## Contributing

In order to contribute to this library, follow this workflow:

- Fork the repository
- Create a feature branch
- Work on the feature 
- Run tests to verify that the tests are passing
- Open a PR to the upstream
- Be happy about contributing to open source!

## Agent instructions

Coding agents (e.g. GitHub Copilot) read instructions from the repository root.

- `AGENTS.md` – shared, project-specific instructions for everyone working on this repository (committed).
- `AGENTS.local.md` – your own personal instructions (listed in `.gitignore`, never committed).
