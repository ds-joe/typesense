# Relationships between collections

Typesense can join related collections **server-side** in a single search request. There is no client-side eager loading: you declare a `reference` field in the schema, and searches on that collection can then pull fields, filter or sort through the related collection using the `$collection(field)` syntax.

This guide follows one thread from start to finish: declaring the reference, indexing data, loading it with `Query::with()`, filtering and sorting through it, and reading the results.

```php
$collections = $typesense->repository()->collection();
$documents = $typesense->repository()->document();
```

## 1. Declare the reference when creating collections

A field in one collection points at a field of another collection with `reference: '<collection>.<field>'`.

```php
use Yb\Typesense\Data\Schema\Collection;
use Yb\Typesense\Data\Schema\Field;
use Yb\Typesense\Enums\Schema\FieldTypeEnum;

// The target collection must exist first.
$collections->create(new Collection('authors', [
  new Field(name: 'id', type: FieldTypeEnum::STRING, optional: false, index: true),
  new Field(name: 'name', type: FieldTypeEnum::STRING, optional: false, index: true, searchable: true),
]));

$collections->create(new Collection('books', [
  new Field(name: 'id', type: FieldTypeEnum::STRING, optional: false, index: true),
  new Field(name: 'title', type: FieldTypeEnum::STRING, optional: false, index: true, searchable: true),
  new Field(
    name: 'author_id',
    type: FieldTypeEnum::STRING,
    reference: 'authors.id',
    optional: false,
    index: true
  ),
]));
```

`books.author_id` now carries the id of an `authors` document. The reference is what makes `$authors(...)` resolvable when searching `books`.

## 2. Index the documents

```php
use Yb\Typesense\Enums\Document\DocumentImportActionEnum;

$documents->import('authors', [
  ['id' => 'a1', 'name' => 'Alice'],
  ['id' => 'a2', 'name' => 'Bob'],
], DocumentImportActionEnum::UPSERT);

$documents->import('books', [
  ['id' => 'b1', 'title' => 'PHP Book', 'author_id' => 'a1'],
  ['id' => 'b2', 'title' => 'Search Book', 'author_id' => 'a2'],
], DocumentImportActionEnum::UPSERT);
```

## 3. Load related data into hits with `with()`

`Query::with()` appends `$collection(fields)` selectors to `include_fields`:

```php
use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Data\Query\QueryRelation;
use Yb\Typesense\Data\Query\QuerySearch;
use Yb\Typesense\Enums\Query\QueryIncludeStrategyEnum;

$query = (new Query('books'))
  ->search(new QuerySearch('*'))
  ->with(new QueryRelation('authors', ['name'], QueryIncludeStrategyEnum::MERGE));

$result = $documents->search($query);
// include_fields = "$authors(name, strategy:merge)"
```

The relation's strategy decides how the joined data is shaped:

| Strategy | Effect on the hit |
|---|---|
| `MERGE` | The joined fields are flattened onto the parent document. |
| `NEST` | The joined document is nested under an object keyed by the collection name. |
| `NEST_ARRAY` | The joined documents are nested under an array keyed by the collection name. |

Several relations can be loaded at once:

```php
$query->with(
  new QueryRelation('authors', ['name'], QueryIncludeStrategyEnum::MERGE),
  new QueryRelation('genres', '*', QueryIncludeStrategyEnum::NEST),
);
```

`QueryRelation` also supports `setCollection()`, `setFields()`, `setStrategy()`, `toSelector()` (the `$authors(name)` string) and `toInclude()` (the resulting `QueryInclude`). If you prefer the low-level API, `include()` does the same:

```php
use Yb\Typesense\Data\Query\QueryInclude;

$query->include(new QueryInclude('$authors(name)', QueryIncludeStrategyEnum::MERGE));
```

### Validation

`Query::with()` validates each relation before storing it (via `TypesenseQueryValidator::validateRelation()`):

- collection name is non-empty and contains only letters, digits, `_` or `-`;
- fields are `*` or a non-empty list of plain field names (no `(`, `)` or `,`).

Invalid relations throw `Yb\Typesense\Exceptions\Query\QueryProcessingException`.

## 4. Filter by related data

Join filters use `$collection(field:value)` inside `filter_by`. The typed `QueryFilter` field name does not allow parentheses, so use the raw parameter path:

```php
$result = $documents->searchRaw('books', [
  'q' => '*',
  'filter_by' => '$authors(name:Alice)',
]);
```

You can also pass a raw expression to the filter-aware document methods (`updateBy()`, `deleteBy()`, `all()`, `export()`):

```php
$documents->deleteBy('books', '$authors(name:Bob)');
```

## 5. Sort by related data

Sorting through a join uses the same selector syntax in `sort_by`:

```php
$result = $documents->searchRaw('books', [
  'q' => '*',
  'sort_by' => '$authors(name:asc)',
]);
```

The referenced field must be sort-enabled in the joined collection's schema (`sortable: true` on the `Field`).

## 6. Read the results

`search()` returns the Typesense response array; joined fields follow the chosen strategy. The plain document methods (`find`, `findOrFail`, `all`, `export`) return base documents only - joins apply to searches.

```php
foreach ($result['hits'] as $hit) {
  $hit['document']; // book fields plus the joined author data
}
```

## Putting it together

```php
use Yb\Typesense\Data\Connection\Connection;
use Yb\Typesense\Data\Connection\ConnectionConfig;
use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Data\Query\QueryRelation;
use Yb\Typesense\Data\Query\QuerySearch;
use Yb\Typesense\Enums\Query\QueryIncludeStrategyEnum;
use Yb\Typesense\Typesense;

$config = [
  'api_key' => 'YOUR_API_KEY',
  'nodes' => [['host' => 'localhost', 'port' => '8108']],
];

$typesense = new Typesense(
  new Connection(ConnectionConfig::fromArray($config))
);

$documents = $typesense->repository()->document();

$query = (new Query('books'))
  ->search(new QuerySearch('*'))
  ->with(
    new QueryRelation('authors', ['name'], QueryIncludeStrategyEnum::MERGE),
    new QueryRelation('genres', ['name'], QueryIncludeStrategyEnum::NEST),
  )
  ->paginate(new QueryPaginate(10, 1));

$books = $documents->search($query);
```

## Notes and limitations

- Create the referenced collection before the collection that points at it.
- The referencing field should be indexed, and the joined field must be indexed (and sort-enabled for join sorting) to be usable.
- `with()` does not deduplicate relation selectors; loading the same collection twice sends both selectors.
- Join depth and exact response shapes are server behavior - verify against your Typesense version.

Related: [Queries](queries.md) · [Documents](documents.md) · [Collections](collections.md)
