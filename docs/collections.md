# Collections

A collection is a Typesense search index with a declared schema. This guide covers the collection repository, the schema models it sends, and the exceptions it throws.

```php
use Yb\Typesense\Data\Schema\Collection;
use Yb\Typesense\Data\Schema\Field;
use Yb\Typesense\Enums\Schema\FieldTypeEnum;

$collection = new Collection(
  'products',
  [
    new Field(name: 'title', type: FieldTypeEnum::STRING, index: true, searchable: true),
    new Field(name: 'created_at', type: FieldTypeEnum::INT64, index: true, sortable: true),
  ],
  'created_at'
);
```

---

# `Yb\Typesense\Repositories\TypesenseCollectionRepository`

```php
public function __construct(Connection $connection)
```

| Method | Signature | Description |
|---|---|---|
| `connection` | `connection(): Connection` | The connection backing this repository. |
| `collection` | `collection(string $name): Typesense\Collection` | Verify the collection exists (cached) and return the Typesense resource. **Throws** `TypesenseCollectionNotFoundException`. |
| `get` | `get(string $name): array` | Retrieve the full collection definition. **Throws** `TypesenseCollectionNotFoundException`. |
| `create` | `create(Collection $collection): mixed` | Create the collection from a schema. **Throws** `TypesenseCollectionAlreadyExistsException`. |
| `update` | `update(string $name, CollectionAlteration $alterations): array` | Apply a schema `PATCH`. **Throws** `TypesenseCollectionNotFoundException`. |
| `delete` | `delete(string $name): array` | Delete the collection and its documents. **Throws** `TypesenseCollectionNotFoundException`. |
| `clone` | `clone(string $source, string $target, bool $copyDocuments = false): array` | Clone schema/overrides/synonyms (and optionally documents) into a new collection. **Throws** both collection exceptions. |
| `list` | `list(int $offset = 0, ?int $limit = null, array $excludeFields = []): array` | List collection summaries. **Throws** `InvalidArgumentException` for negative `offset`/`limit`. |

Existence checks are cached per collection name for the lifetime of the repository and invalidated by `create()`/`delete()`.

```php
$collections = $typesense->repository()->collection();

$collections->create($collection);              // create
$collections->get('products');                   // retrieve definition
$collections->collection('products');            // Typesense\Collection resource
$collections->list(offset: 0, limit: 10, excludeFields: ['fields']);
$collections->clone('products', 'products_v2', copyDocuments: true);
$collections->update('products', new CollectionAlteration(added: [$emailField]));
$collections->delete('products');
```

---

# `Yb\Typesense\Data\Schema\Collection`

Declarative collection schema; `toArray()` produces the create-collection payload.

```php
public function __construct(
  string $name,
  array $fields = [],                       // Collection::fields -> list<Field>
  ?string $default_sorting_field = null,     // numeric, non-optional, indexed
  ?bool $enable_nested_fields = null         // null leaves it to Typesense
)
```

**Throws:** `InvalidArgumentException` when a field entry is not a `Field`, or when the default sorting field is not a declared numeric, non-optional, indexed field.

| Method | Signature | Description |
|---|---|---|
| `getName` / `setName` | `getName(): string` / `setName(string $name): self` | Collection name (trimmed). |
| `getFields` / `setFields` | `getFields(): array` / `setFields(array $fields): self` | Field list; setter re-validates the default sorting field. |
| `getDefaultSortingField` / `setDefaultSortingField` | `getDefaultSortingField(): ?string` / `setDefaultSortingField(?string $default_sorting_field): self` | Default sort field; `null`/empty omits it from the payload. |
| `getEnableNestedFields` / `setEnableNestedFields` | `getEnableNestedFields(): ?bool` / `setEnableNestedFields(?bool $enable_nested_fields): self` | Needed for `object` fields. |
| `toArray` | `toArray(): array` | Typesense create payload: `name`, `fields`, optional `default_sorting_field` and `enable_nested_fields`. |

```php
$payload = $collection->toArray();
// ['name' => 'products', 'fields' => [...], 'default_sorting_field' => 'created_at']
```

---

# `Yb\Typesense\Data\Schema\Field`

One schema field. `toArray()` emits only non-default options; `optional` and `index` are always emitted.

```php
public function __construct(
  string $name,
  FieldTypeEnum $type,
  ?string $reference = null,   // e.g. 'countries.id'
  bool $facet = false,
  bool $searchable = false,
  bool $optional = false,
  bool $index = true,
  bool $sortable = false,
  bool $infix = false,
  bool $store = true,
  ?string $locale = null,
  bool $rangeIndex = false,
  bool $stem = false,
  int $truncateLen = 100,
  int $numDim = 0,
  string $vecDist = 'cosine',
  array $tokenSeparators = [],
  array $symbolsToIndex = [],
)
```

**Throws:** `InvalidArgumentException` for `truncateLen < 1`, `numDim < 0`, `vecDist` not `cosine`/`ip`, or non-string/empty entries in `tokenSeparators`/`symbolsToIndex`.

| Method | Signature | Notes |
|---|---|---|
| `getName` / `setName` | `getName(): string` / `setName(string $name): self` | Trimmed. |
| `getType` / `setType` | `getType(): FieldTypeEnum` / `setType(FieldTypeEnum $type): self` | |
| `getReference` / `setReference` | `getReference(): ?string` / `setReference(?string $reference): self` | Empty becomes `null`. |
| `getFacet` / `setFacet` | `getFacet(): bool` / `setFacet(bool $facet): self` | Facets need `index: true`. |
| `getSearchable` / `setSearchable` | `getSearchable(): bool` / `setSearchable(bool $searchable): self` | |
| `getOptional` / `setOptional` | `getOptional(): bool` / `setOptional(bool $optional): self` | |
| `getIndex` / `setIndex` | `getIndex(): bool` / `setIndex(bool $index): self` | |
| `getSort` / `setSort` | `getSort(): bool` / `setSort(bool $sortable): self` | |
| `getInfix` / `setInfix` | `getInfix(): bool` / `setInfix(bool $infix): self` | |
| `getStore` / `setStore` | `getStore(): bool` / `setStore(bool $store): self` | |
| `getLocale` / `setLocale` | `getLocale(): ?string` / `setLocale(?string $locale): self` | Empty clears. |
| `getRangeIndex` / `setRangeIndex` | `getRangeIndex(): bool` / `setRangeIndex(bool $rangeIndex): self` | |
| `getStem` / `setStem` | `getStem(): bool` / `setStem(bool $stem): self` | |
| `getTruncateLen` / `setTruncateLen` | `getTruncateLen(): int` / `setTruncateLen(int $truncateLen): self` | Throws when `< 1`. |
| `getNumDim` / `setNumDim` | `getNumDim(): int` / `setNumDim(int $numDim): self` | Throws when `< 0`. |
| `getVecDist` / `setVecDist` | `getVecDist(): string` / `setVecDist(string $vecDist): self` | Throws unless `cosine` or `ip`. |
| `getTokenSeparators` / `setTokenSeparators` | `getTokenSeparators(): array` / `setTokenSeparators(array $tokenSeparators): self` | Throws on invalid entries. |
| `getSymbolsToIndex` / `setSymbolsToIndex` | `getSymbolsToIndex(): array` / `setSymbolsToIndex(array $symbolsToIndex): self` | Throws on invalid entries. |
| `isSearchable` | `isSearchable(): bool` | `searchable && index && type->isTextSearchable()`. |
| `cloneAsOptional` | `cloneAsOptional(): self` | Copy with `optional = true` (for adding required fields to non-empty collections). |
| `toArray` | `toArray(): array` | Typesense field payload. |

---

# `Yb\Typesense\Data\Schema\CollectionAlteration`

Immutable schema diff for a collection `PATCH`.

```php
public function __construct(
  array $added = [],    // list<Field>
  array $changed = [],  // list<Field> (dropped then re-added)
  array $dropped = [],  // list<string>
  array $blocked = [],  // list<string> differences that require recreating the collection
)
```

**Throws:** `InvalidArgumentException` for wrong entry types, blank names, duplicates, or a field name appearing in more than one bucket.

Public readonly properties: `added`, `changed`, `dropped`, `blocked`.

| Method | Signature | Description |
|---|---|---|
| `isEmpty` | `isEmpty(): bool` | No patch operations and no blocked differences. |
| `hasPatchOperations` | `hasPatchOperations(): bool` | At least one add/change/drop. |
| `hasBlocked` | `hasBlocked(): bool` | At least one unpatchable difference. |
| `operationCount` | `operationCount(): int` | Entries `toArray()` will emit (changes count twice). |
| `withOptionalAdditions` | `withOptionalAdditions(): self` | Copy where added fields are marked optional. |
| `toArray` | `toArray(): array` | `['fields' => [...]]` ordered: drops, changed drop+add, additions. |

```php
$alteration = new CollectionAlteration(
  added: [new Field(name: 'email', type: FieldTypeEnum::STRING, optional: true, index: true)],
  dropped: ['legacy_field'],
);

$repository->collection()->update('products', $alteration);
```

---

# Exceptions

| Class | Extends | Constructor | Accessors |
|---|---|---|---|
| `Yb\Typesense\Exceptions\Schema\TypesenseCollectionNotFoundException` | `Typesense\Exceptions\ObjectNotFound` | `__construct(string $collectionName, ?Throwable $previous = null)` (code 404) | `getCollectionName(): string` |
| `Yb\Typesense\Exceptions\Schema\TypesenseCollectionAlreadyExistsException` | `Typesense\Exceptions\ObjectAlreadyExists` | `__construct(string $collectionName, ?Throwable $previous = null)` (code 409) | `getCollectionName(): string` |

```php
use Yb\Typesense\Exceptions\Schema\TypesenseCollectionNotFoundException;

try {
  $collections->get('missing');
} catch (TypesenseCollectionNotFoundException $exception) {
  $exception->getCollectionName(); // "missing"
}
```

---

# `Yb\Typesense\Enums\Schema\FieldTypeEnum`

String-backed enum of Typesense field types with one helper.

| Case | Value | Case | Value |
|---|---|---|---|
| `STRING` | `string` | `INT32_ARRAY` | `int32[]` |
| `STRING_ARRAY` | `string[]` | `INT64` | `int64` |
| `INT32` | `int32` | `INT64_ARRAY` | `int64[]` |
| `FLOAT` | `float` | `FLOAT_ARRAY` | `float[]` |
| `BOOL` | `bool` | `BOOL_ARRAY` | `bool[]` |
| `GEOPOINT` | `geopoint` | `GEOPOINT_ARRAY` | `geopoint[]` |
| `GEOPOLYGON` | `geopolygon` | `OBJECT` | `object` |
| `OBJECT_ARRAY` | `object[]` | `STRING_WILDCARD` | `string*` |
| `IMAGE` | `image` | `AUTO` | `auto` |

`isTextSearchable(): bool` returns `true` only for `STRING`, `STRING_ARRAY`, `STRING_WILDCARD` and `AUTO` (the types Typesense accepts in `query_by`).

Next: [Documents](documents.md) · [Queries](queries.md)
