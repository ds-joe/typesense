# yb/typesense

A typed PHP client for the [Typesense](https://typesense.org) search engine, built on the official [`typesense/typesense-php`](https://github.com/typesense/typesense-php) client.

`yb/typesense` provides a structured API for managing connections, collections, documents, and search queries, with typed models and centralized validation.

## Features

- **Connection management:** validate connection settings and lazily create the underlying Typesense client.
- **Collection and schema operations:** create, inspect, alter, clone, list, and delete collections using typed schema models.
- **Document operations:** index, upsert, update, delete, bulk import and export, search, and multi-search.
- **Fluent queries:** build searches with filters, sorting, field selection, pagination, grouping, highlighting, and related-record loading.
- **Type safety:** use typed parameter objects and enums, with centralized query and schema validation and domain-specific exceptions.

## Requirements

- PHP `^8.4`
- `symfony/http-client` `^8.2`
- `typesense/typesense-php` `^6.1`
- A running Typesense server

## Installation

Install the package with Composer:

```bash
composer require yb/typesense
```

## Quick start

Create a connection configuration and use the package facade to access a repository:

```php
use Yb\Typesense\Data\Connection\Connection;
use Yb\Typesense\Data\Connection\ConnectionConfig;
use Yb\Typesense\Typesense;

$config = [
    'api_key' => 'YOUR_API_KEY',
    'nodes' => [['host' => 'localhost', 'port' => '8108']],
];

$typesense = new Typesense(
    new Connection(ConnectionConfig::fromArray($config))
);

$collections = $typesense->repository()->collection()->list();
```

Connection settings are provided as an array to `ConnectionConfig::fromArray()`; the package does not include framework-specific configuration files. See the [getting started guide](docs/getting-started.md) for the full configuration options and setup instructions.

## Documentation

Browse the [published documentation](https://ds-joe.github.io/typesense/) or start with the [documentation index](docs/index.md). The guides cover:

| Guide | Contents |
|---|---|
| [Getting started](docs/getting-started.md) | Installation, configuration, and connection setup |
| [Collections](docs/collections.md) | Collection operations and schema models |
| [Documents](docs/documents.md) | Document operations and import/export |
| [Queries](docs/queries.md) | Query building and search parameters |
| [Relationships](docs/relationships.md) | Loading related collection data |
| [Validation and transformation](docs/validation-and-transformation.md) | Validators, transformers, and exceptions |
| [Enums and reference](docs/enums-and-reference.md) | Enums and the complete class index |

## Build the documentation locally

After installing the Composer dependencies, run:

```bash
composer docs:check
composer docs:api
composer docs:build
php -S localhost:8000 -t build/docs
```

The generated site is available at `http://localhost:8000`.
