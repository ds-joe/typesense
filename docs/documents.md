# Documents

This guide covers every document operation in `TypesenseDocumentRepository`—searching, multi-search, single CRUD, bulk update/delete by filter, truncating, JSONL import, and export—with real PHP examples and array outputs.

## Choosing the Right Read Method

| Method | Best For | Missing Collection | Missing Document |
|---|---|---|---|
| `search(Query)` | Standard fluent queries | Throws `TypesenseCollectionNotFoundException` | Returns `found: 0, hits: []` |
| `searchRaw(string, array)` | Escape hatch for raw Typesense params | Throws `TypesenseCollectionNotFoundException` | Returns `found: 0, hits: []` |
| `multiSearch(array, ?QueryParameter, bool)` | Running multiple searches in one HTTP call | Handled by Typesense response | Per-result `found: 0` |
| `find(string, string)` | Lookup by ID where missing is normal | Throws `TypesenseCollectionNotFoundException` | Returns `null` |
| `findOrFail(string, string)` | Lookup by ID where missing is an error | Throws `TypesenseCollectionNotFoundException` | Throws `TypesenseDocumentNotFoundException` |
| `all(string, ...)` | Exporting & decoding all matching docs | Throws `TypesenseCollectionNotFoundException` | Returns `[]` |
| `export(string, ...)` | Raw JSONL stream for backups or ETL | Throws `TypesenseCollectionNotFoundException` | Returns `''` |

## Searching Documents

### Fluent `search()`

```php
use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Data\Query\QueryFilter;
use Yb\Typesense\Data\Query\QueryPaginate;
use Yb\Typesense\Data\Query\QuerySearch;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;

$query = (new Query('products'))
    ->search(new QuerySearch('mechanical keyboard'))
    ->queryBy(['title', 'description'])
    ->filterBy(new QueryFilter('price', [50, 200], QueryFilterTypeEnum::RANGE))
    ->paginate(new QueryPaginate(perPage: 10, page: 1));

$result = $typesense->repository()->document()->search($query);
```

**Expected output** *(representative Typesense server response)*:

```php
# Representative Typesense server response
[
    'facet_counts' => [],
    'found' => 1,
    'hits' => [
        [
            'document' => [
                'id' => '101',
                'title' => 'Mechanical Keyboard Pro',
                'description' => 'Hot-swappable mechanical switches',
                'price' => 129.99,
            ],
            'highlight' => [
                'title' => [
                    'matched_tokens' => ['Mechanical', 'Keyboard'],
                    'snippet' => '<mark>Mechanical</mark> <mark>Keyboard</mark> Pro',
                ],
            ],
            'text_match' => 578730123365187705,
        ],
    ],
    'out_of' => 1240,
    'page' => 1,
    'request_params' => ['collection_name' => 'products', 'per_page' => 10, 'q' => 'mechanical keyboard'],
    'search_time_ms' => 2,
]
```

### Raw `searchRaw()`

Use `searchRaw()` when you need Typesense parameters not yet exposed on `Query` (such as `facet_by` or joined `sort_by`).

```php
$result = $typesense->repository()->document()->searchRaw('products', [
    'q' => 'keyboard',
    'query_by' => 'title',
    'facet_by' => 'category',
    'per_page' => 5,
]);
```

**Expected output** *(representative Typesense server response)*:

```php
# Representative Typesense server response
[
    'facet_counts' => [
        [
            'field_name' => 'category',
            'counts' => [['count' => 12, 'value' => 'peripherals']],
        ],
    ],
    'found' => 12,
    'hits' => [
        ['document' => ['id' => '101', 'title' => 'Mechanical Keyboard Pro', 'category' => 'peripherals']],
    ],
    'out_of' => 1240,
    'page' => 1,
]
```

### Multi-Search `multiSearch()`

Runs multiple `Query` objects in one `POST /multi_search` call.

```php
use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Data\Query\QueryParameter;
use Yb\Typesense\Data\Query\QuerySearch;
use Yb\Typesense\Enums\Query\QueryParameterEnum;

$common = (new QueryParameter())->set(QueryParameterEnum::QUERY_BY, 'title');

$response = $typesense->repository()->document()->multiSearch(
    queries: [
        (new Query('products'))->search(new QuerySearch('keyboard')),
        (new Query('articles'))->search(new QuerySearch('keyboard')),
    ],
    common: $common,
    union: false,
);
```

**Expected output** *(representative Typesense server response)*:

```php
# Representative Typesense server response
[
    'results' => [
        ['found' => 12, 'hits' => [['document' => ['id' => '101', 'title' => 'Mechanical Keyboard Pro']]]],
        ['found' => 3, 'hits' => [['document' => ['id' => '9', 'title' => 'Best Keyboard Switches']]]],
    ],
]
```

## Finding & Reading Documents

```php
$docs = $typesense->repository()->document();

# Returns null when doc is missing (still throws if collection is missing)
$doc = $docs->find('products', '101');
$missing = $docs->find('products', 'does-not-exist');

# Throws TypesenseDocumentNotFoundException when missing
$required = $docs->findOrFail('products', '101');

# Export & decode all matching docs into a PHP array
use Yb\Typesense\Data\Query\QueryFilter;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;

$peripherals = $docs->all(
    'products',
    new QueryFilter('category', 'peripherals', QueryFilterTypeEnum::EXACT),
);
```

**Expected outputs** *(representative Typesense server responses)*:

```php
# find('products', '101')
['id' => '101', 'title' => 'Mechanical Keyboard Pro', 'price' => 129.99]

# find('products', 'does-not-exist')
null

# all('products', QueryFilter('category', 'peripherals', EXACT))
[
    ['id' => '101', 'title' => 'Mechanical Keyboard Pro', 'category' => 'peripherals'],
    ['id' => '104', 'title' => 'Wireless Mouse', 'category' => 'peripherals'],
]
```

## Creating, Upserting & Updating Documents

```php
$docs = $typesense->repository()->document();

# Create (fails if id exists)
$created = $docs->create('products', [
    'id' => '201',
    'title' => 'Studio Headphones',
    'price' => 199.00,
]);

# Upsert (create or replace)
$saved = $docs->upsert('products', [
    'id' => '201',
    'title' => 'Studio Headphones MK2',
    'price' => 219.00,
]);

# Partial update by ID
$updated = $docs->update('products', '201', ['price' => 189.00]);

# Partial update by filter
use Yb\Typesense\Data\Query\QueryFilter;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;

$bulkUpdated = $docs->updateBy(
    'products',
    ['in_stock' => false],
    new QueryFilter('category', 'clearance', QueryFilterTypeEnum::EXACT),
);
```

**Expected output** *(representative Typesense server responses)*:

```php
# update('products', '201', ['price' => 189.00])
['id' => '201', 'title' => 'Studio Headphones MK2', 'price' => 189.00]

# updateBy(...)
['num_updated' => 14]
```

## Deleting & Truncating Documents

```php
$docs = $typesense->repository()->document();

$deleted   = $docs->delete('products', '201');
$byFilter  = $docs->deleteBy('products', 'price:<10');
$truncated = $docs->truncate('products');
```

**Expected output** *(representative Typesense server responses)*:

```php
# delete('products', '201')
['id' => '201', 'title' => 'Studio Headphones MK2', 'price' => 189.00]

# deleteBy('products', 'price:<10')
['num_deleted' => 5]

# truncate('products')
['num_deleted' => 1240]
```

## Bulk Import & Export

```php
use Yb\Typesense\Data\Query\DocumentExportParameter;
use Yb\Typesense\Data\Query\DocumentImportParameter;
use Yb\Typesense\Enums\Document\DocumentImportActionEnum;
use Yb\Typesense\Enums\Document\DocumentImportDirtyValuesEnum;

$docs = $typesense->repository()->document();

# Bulk import
$importParams = new DocumentImportParameter(
    action: DocumentImportActionEnum::UPSERT,
    batchSize: 250,
    returnId: true,
    dirtyValues: DocumentImportDirtyValuesEnum::COERCE_OR_DROP,
);

$results = $docs->import('products', [
    ['id' => '301', 'title' => 'Monitor Stand', 'price' => 79.00],
    ['id' => '302', 'title' => 'Desk Mat', 'price' => 29.00],
], $importParams);

# Export as raw JSONL
$jsonl = $docs->export('products', new DocumentExportParameter(
    filterBy: 'price:>=100',
    includeFields: ['id', 'title', 'price'],
    excludeFields: ['embedding'],
));
```

**Expected outputs** *(representative Typesense server responses)*:

```php
# import(...)
[
    ['success' => true, 'id' => '301'],
    ['success' => true, 'id' => '302'],
]
```

```jsonl
{"id":"101","title":"Mechanical Keyboard Pro","price":129.99}
{"id":"103","title":"Webcam 4K","price":159.0}
```

## Related Classes

- `TypesenseDocumentRepository` · `DocumentImportParameter` · `DocumentExportParameter`
- `DocumentImportActionEnum` · `DocumentImportDirtyValuesEnum`
- `TypesenseDocumentNotFoundException` · `TypesenseCollectionNotFoundException`
