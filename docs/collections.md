# Collections

Collections are the Typesense equivalent of database tables. This guide covers every collection workflow—defining schemas, creating, inspecting, altering (`PATCH`), cloning, listing, and deleting—with complete PHP examples and array outputs.

## Defining a Schema

Build a `Collection` from `Field` instances and `FieldTypeEnum` cases.

```php
use Yb\Typesense\Data\Schema\Collection;
use Yb\Typesense\Data\Schema\Field;
use Yb\Typesense\Enums\Schema\FieldTypeEnum;

$schema = new Collection(
    name: 'products',
    fields: [
        new Field('title', FieldTypeEnum::STRING, searchable: true, sortable: true),
        new Field('category', FieldTypeEnum::STRING, facet: true, searchable: true),
        new Field('price', FieldTypeEnum::FLOAT, facet: true),
        new Field('sku', FieldTypeEnum::STRING, facet: true, infix: true, truncateLen: 64),
        new Field('created_at', FieldTypeEnum::INT64),
        new Field('country_id', FieldTypeEnum::STRING, reference: 'countries.id'),
    ],
    default_sorting_field: 'created_at',
    enable_nested_fields: false,
);

$payload = $schema->toArray();
```

**Expected output** *(local `Collection::toArray()` payload)*:

```php
[
    'name' => 'products',
    'fields' => [
        ['name' => 'title', 'type' => 'string', 'optional' => false, 'index' => true, 'sort' => true],
        ['name' => 'category', 'type' => 'string', 'optional' => false, 'index' => true, 'facet' => true],
        ['name' => 'price', 'type' => 'float', 'optional' => false, 'index' => true, 'facet' => true],
        ['name' => 'sku', 'type' => 'string', 'optional' => false, 'index' => true, 'facet' => true, 'infix' => true, 'truncate_len' => 64],
        ['name' => 'created_at', 'type' => 'int64', 'optional' => false, 'index' => true],
        ['name' => 'country_id', 'type' => 'string', 'optional' => false, 'index' => true, 'reference' => 'countries.id'],
    ],
    'default_sorting_field' => 'created_at',
    'enable_nested_fields' => false,
]
```

### Vector Fields & Helper Methods

```php
use Yb\Typesense\Data\Schema\Field;
use Yb\Typesense\Enums\Schema\FieldTypeEnum;

$embedding = (new Field('embedding', FieldTypeEnum::FLOAT_ARRAY))
    ->setNumDim(1536)
    ->setVecDist('cosine');

$title = new Field('title', FieldTypeEnum::STRING, searchable: true);
$title->isSearchable();       # true
$optionalTitle = $title->cloneAsOptional();
$optionalTitle->getOptional(); # true (original $title stays false)
```

## Creating a Collection

```php
$created = $typesense->repository()->collection()->create($schema);
```

**Expected output** *(representative Typesense server response)*:

```php
# Representative Typesense server response
[
    'name' => 'products',
    'num_documents' => 0,
    'fields' => [
        ['name' => 'title', 'type' => 'string', 'facet' => false, 'index' => true, 'optional' => false],
        ['name' => 'price', 'type' => 'float', 'facet' => true, 'index' => true, 'optional' => false],
    ],
    'default_sorting_field' => 'created_at',
    'created_at' => 1735200000,
]
```

## Retrieving a Collection & Resource Handle

```php
$repo = $typesense->repository()->collection();

# Full collection schema from Typesense
$definition = $repo->get('products');

# Lightweight client-side handle (verifies existence first)
$handle = $repo->collection('products');
```

**Expected output** *(representative Typesense server response for `get()`)*:

```php
# Representative Typesense server response
[
    'name' => 'products',
    'num_documents' => 1240,
    'fields' => [
        ['name' => 'title', 'type' => 'string', 'facet' => false, 'index' => true, 'optional' => false],
        ['name' => 'price', 'type' => 'float', 'facet' => true, 'index' => true, 'optional' => false],
    ],
    'default_sorting_field' => 'created_at',
    'enable_nested_fields' => false,
    'created_at' => 1735200000,
]
```

## Listing Collections

Pagination and field exclusion are applied **client-side** because `typesense-php` `6.1` does not forward query parameters on the list endpoint.

```php
$summaries = $typesense->repository()->collection()->list(
    offset: 0,
    limit: 2,
    excludeFields: ['fields'],
);
```

**Expected output** *(representative Typesense server response after excluding `fields`)*:

```php
# Representative Typesense server response
[
    ['name' => 'countries', 'num_documents' => 195, 'created_at' => 1735100000],
    ['name' => 'products', 'num_documents' => 1240, 'created_at' => 1735200000],
]
```

## Altering a Collection (`PATCH`)

Typesense applies collection schema `PATCH` operations **in exact array order**. Changing a field drops it first and immediately re-adds its new definition. Unpatchable changes (like changing `default_sorting_field`) belong in `$blocked`.

<figure class="doc-diagram">
  <svg viewBox="0 0 760 190" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="CollectionAlteration PATCH payload ordering">
    <defs>
      <marker id="arr-col" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
        <path d="M 0 0 L 10 5 L 0 10 z" fill="var(--diagram-line)"/>
      </marker>
    </defs>
    <rect x="20" y="24" width="160" height="72" rx="9" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.5"/>
    <text x="100" y="50" text-anchor="middle" font-size="13" font-weight="700" fill="var(--diagram-text)">1. dropped</text>
    <text x="100" y="70" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">{name, drop: true}</text>
    <line x1="180" y1="60" x2="218" y2="60" stroke="var(--diagram-line)" stroke-width="1.5" marker-end="url(#arr-col)"/>
    <rect x="225" y="24" width="215" height="72" rx="9" fill="var(--diagram-node-alt)" stroke="var(--diagram-border-blue)" stroke-width="1.5"/>
    <text x="332" y="48" text-anchor="middle" font-size="13" font-weight="700" fill="var(--diagram-text)">2. changed (×2 ops)</text>
    <text x="332" y="66" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">{name, drop: true}</text>
    <text x="332" y="82" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">then full Field::toArray()</text>
    <line x1="440" y1="60" x2="478" y2="60" stroke="var(--diagram-line)" stroke-width="1.5" marker-end="url(#arr-col)"/>
    <rect x="485" y="24" width="175" height="72" rx="9" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.5"/>
    <text x="572" y="50" text-anchor="middle" font-size="13" font-weight="700" fill="var(--diagram-text)">3. added</text>
    <text x="572" y="70" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">full Field::toArray()</text>
    <rect x="20" y="122" width="640" height="48" rx="9" fill="var(--diagram-node-accent)" stroke="var(--diagram-border-accent)" stroke-width="1.4" stroke-dasharray="5 4"/>
    <text x="340" y="143" text-anchor="middle" font-size="12.5" font-weight="700" fill="var(--diagram-text)">blocked (excluded from PATCH payload)</text>
    <text x="340" y="159" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">e.g. default_sorting_field changed — requires recreating the collection</text>
  </svg>
  <figcaption>Deterministic payload order produced by <code>CollectionAlteration::toArray()</code>.</figcaption>
</figure>

```php
use Yb\Typesense\Data\Schema\CollectionAlteration;
use Yb\Typesense\Data\Schema\Field;
use Yb\Typesense\Enums\Schema\FieldTypeEnum;

$diff = new CollectionAlteration(
    added: [new Field('brand', FieldTypeEnum::STRING, facet: true)],
    changed: [new Field('price', FieldTypeEnum::FLOAT, facet: true)],
    dropped: ['old_sku'],
    blocked: ['default_sorting_field changed from price to created_at'],
);

# Relax added fields to optional when altering a populated collection
$safeDiff = $diff->withOptionalAdditions();

$safeDiff->operationCount(); # 4 (1 drop + 2 for changed + 1 add)
$safeDiff->hasBlocked();     # true

if ($safeDiff->hasPatchOperations()) {
    $patchPayload = $safeDiff->toArray();
    $updated = $typesense->repository()->collection()->update('products', $safeDiff);
}
```

**Expected output** *(local `CollectionAlteration::toArray()` payload)*:

```php
[
    'fields' => [
        ['name' => 'old_sku', 'drop' => true],
        ['name' => 'price', 'drop' => true],
        ['name' => 'price', 'type' => 'float', 'optional' => false, 'index' => true, 'facet' => true],
        ['name' => 'brand', 'type' => 'string', 'optional' => true, 'index' => true, 'facet' => true],
    ],
]
```

## Cloning a Collection

```php
$cloned = $typesense->repository()->collection()->clone('products', 'products_v2', copyDocuments: true);
```

**Expected output** *(representative Typesense server response)*:

```php
# Representative Typesense server response
[
    'name' => 'products_v2',
    'num_documents' => 1240,
    'fields' => [
        ['name' => 'title', 'type' => 'string', 'index' => true, 'optional' => false],
        ['name' => 'price', 'type' => 'float', 'facet' => true, 'index' => true, 'optional' => false],
    ],
    'default_sorting_field' => 'created_at',
    'created_at' => 1735205000,
]
```

## Deleting a Collection

```php
$deleted = $typesense->repository()->collection()->delete('products_old');
```

**Expected output** *(representative Typesense server response)*:

```php
# Representative Typesense server response
[
    'name' => 'products_old',
    'num_documents' => 84,
    'fields' => [
        ['name' => 'title', 'type' => 'string', 'index' => true, 'optional' => false],
    ],
    'created_at' => 1730000000,
]
```

## Related Classes

- `TypesenseCollectionRepository` · `Collection` · `Field` · `CollectionAlteration` · `FieldTypeEnum`
- `TypesenseCollectionNotFoundException` · `TypesenseCollectionAlreadyExistsException`
