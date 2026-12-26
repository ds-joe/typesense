# yb/typesense

A PHP client for the [Typesense](https://typesense.org) search engine, built on top of the official `typesense/typesense-php` client.

## Features

- **Validated connection layer** — `ConnectionConfig` normalizes and validates settings; `Connection` manages a lazily created Typesense client.
- **Collection management** — create, inspect, alter (schema `PATCH`), clone, list and delete collections, with typed schema models (`Collection`, `Field`, `CollectionAlteration`).
- **Document operations** — index, upsert, update, delete, bulk import/export, search and multi-search.
- **Fluent query builder** — `Query` with filters, sorting, projection, pagination, grouping and highlighting, compiled to Typesense parameters by `TypesenseQueryTransformer`.
- **Centralized validation** — query and schema validators plus domain exceptions (`QueryProcessingException`, collection and document exceptions).
- **Typed enums** for every parameter, filter operator, sort direction, field type and import action.

## Requirements

- PHP `^8.4`
- `symfony/http-client` `^8.2`
- `typesense/typesense-php` `^6.1`
- A running Typesense server

## Installation

```bash
composer require yb/typesense
```

## Configuration

Connection settings are a plain array passed to `ConnectionConfig::fromArray()`; the package ships no config files. Use placeholder values such as `'api_key' => 'YOUR_API_KEY'` and `'nodes' => [['host' => 'localhost', 'port' => '8108']]`.

See [Getting started](docs/getting-started.md) for the full configuration structure and connection setup.

## Quick start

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

## Documentation

Complete guides, with every public class and method, live in [`docs/`](docs/index.md):

| Guide | Description |
|---|---|
| [docs/index.md](docs/index.md) | Documentation overview, reading order and all guides |
| [docs/getting-started.md](docs/getting-started.md) | Requirements, installation, configuration, bootstrapping, the facade and connection classes |
| [docs/collections.md](docs/collections.md) | Collection repository and the schema models (`Collection`, `Field`, `CollectionAlteration`) |
| [docs/documents.md](docs/documents.md) | Document repository and the import/export parameter objects |
| [docs/queries.md](docs/queries.md) | The `Query` builder and all query parameter objects |
| [docs/relationships.md](docs/relationships.md) | Joining related collections end to end, from schema references to loaded search hits |
| [docs/validation-and-transformation.md](docs/validation-and-transformation.md) | Validators, transformers and exceptions |
| [docs/enums-and-reference.md](docs/enums-and-reference.md) | Every enum and a complete class index |

Build the docs locally with PHP only:

```bash
composer docs:check   # verify internal links
composer docs:build   # render Markdown to build/docs
composer docs:api     # generate the phpDocumentor class reference
php -S localhost:8000 -t build/docs
```
