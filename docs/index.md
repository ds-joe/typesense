# yb/typesense documentation

`yb/typesense` is a PHP client for [Typesense](https://typesense.org), a typo-tolerant search engine. It wraps the official `typesense/typesense-php` client with a validated connection layer, typed schema and query value objects, repositories for collections and documents, and transformers that compile the fluent `Query` builder into Typesense search parameters.

## Reading order

1. [Getting started](getting-started.md) — requirements, installation, configuration, bootstrapping, the `Typesense` facade, `ConnectionConfig`, `Connection` and the master `TypesenseRepository`.
2. [Collections](collections.md) — create, inspect, alter, clone, list and delete collections; the `Collection`, `Field` and `CollectionAlteration` schema models.
3. [Documents](documents.md) — index, fetch, update, delete, import, export, search and multi-search documents; import/export parameter objects.
4. [Queries](queries.md) — the `Query` builder and every parameter object (`QueryFilter`, `QuerySort`, `QueryInclude`, `QuerySearch`, `QueryPaginate`, `QueryParameter`, `QueryRelation`).
5. [Relationships](relationships.md) — joining related collections end to end: reference fields, `with()`, join filters and sorts.
6. [Validation and transformation](validation-and-transformation.md) — the master validator, the query and schema validators, the query transformer and the exception hierarchy.
7. [Enums and reference](enums-and-reference.md) — every enum case and a complete class index.

## Quick example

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

## Documentation files

| File | Contents |
|---|---|
| [getting-started.md](getting-started.md) | Requirements, installation, configuration, bootstrapping, facade and connection classes |
| [collections.md](collections.md) | Collection repository and schema models |
| [documents.md](documents.md) | Document repository and document parameter objects |
| [queries.md](queries.md) | `Query` builder and query value objects |
| [relationships.md](relationships.md) | Joining related collections: reference fields, `with()`, join filters and sorts |
| [validation-and-transformation.md](validation-and-transformation.md) | Validators, transformers and exceptions |
| [enums-and-reference.md](enums-and-reference.md) | All enums and the class index |

## Notes

- The library targets PHP 8.4+ and Typesense 30.x API semantics.
- Connection settings are documented with placeholder values (`YOUR_API_KEY`, `localhost`); never commit real credentials.
- Every operation reaches Typesense through a lazily created `Typesense\Client` held by `Yb\Typesense\Data\Connection\Connection`.
