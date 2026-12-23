# Documents

Documents are the records indexed inside a collection. This guide covers the document repository, the import/export parameter objects and the document exception.

```php
$documents = $typesense->repository()->document();

$documents->create('users', ['id' => '1', 'username' => 'john', 'created_at' => time()]);
$documents->find('users', '1');
```

Every method resolves its collection through [TypesenseCollectionRepository](collections.md), so a missing collection throws `TypesenseCollectionNotFoundException` before the request is sent.

---

# `Yb\Typesense\Repositories\TypesenseDocumentRepository`

```php
public function __construct(
  TypesenseCollectionRepository $collection,
  ?TypesenseTransformer $transformer = null
)
```

| Method | Signature | Description |
|---|---|---|
| `setTransformer` | `setTransformer(TypesenseTransformer $transformer): self` | Inject the master transformer. |
| `transformer` | `transformer(): TypesenseTransformer` | Get or lazily create it. |
| `search` | `search(Query $query): array` | Validate and render a [`Query`](queries.md), then search its collection. **Throws** `TypesenseCollectionNotFoundException`, `QueryProcessingException`. |
| `searchRaw` | `searchRaw(string $collection, array $params): array` | Search with raw Typesense parameters. **Throws** `TypesenseCollectionNotFoundException`. |
| `multiSearch` | `multiSearch(array $queries, ?QueryParameter $common = null, bool $union = false): array` | Run several queries in one request. **Throws** `TypesenseCollectionNotFoundException`, `QueryProcessingException`. |
| `find` | `find(string $collection, string $id): ?array` | Document by id, or `null` when the document is missing. **Throws** `TypesenseCollectionNotFoundException`. |
| `findOrFail` | `findOrFail(string $collection, string $id): array` | Document by id. **Throws** `TypesenseCollectionNotFoundException`, `TypesenseDocumentNotFoundException`. |
| `all` | `all(string $collection, DocumentExportParameter\|QueryFilter\|array\|null $parameter = null): array` | Decoded documents (via export). **Throws** `TypesenseCollectionNotFoundException`, `JsonException`. |
| `create` | `create(string $collection, array $document): array` | Index one document. **Throws** `TypesenseCollectionNotFoundException`. |
| `upsert` | `upsert(string $collection, array $document): array` | Create or replace one document. **Throws** `TypesenseCollectionNotFoundException`. |
| `update` | `update(string $collection, string $id, array $document): array` | Merge fields into one document. **Throws** `TypesenseCollectionNotFoundException`. |
| `updateBy` | `updateBy(string $collection, array $document, string\|QueryFilter\|array $filterBy): array` | Merge fields into every document matching a filter. **Throws** `TypesenseCollectionNotFoundException`. |
| `delete` | `delete(string $collection, string $id): array` | Delete one document. **Throws** `TypesenseCollectionNotFoundException`. |
| `deleteBy` | `deleteBy(string $collection, string\|QueryFilter\|array $filterBy): array` | Delete every document matching a filter. **Throws** `TypesenseCollectionNotFoundException`. |
| `truncate` | `truncate(string $collection): array` | Delete every document in the collection. **Throws** `TypesenseCollectionNotFoundException`. |
| `import` | `import(string $collection, array $documents, ?DocumentImportParameter $parameter = null): mixed` | Bulk import. Empty `$documents` returns `[]`. **Throws** `TypesenseCollectionNotFoundException`. |
| `export` | `export(string $collection, DocumentExportParameter\|QueryFilter\|array\|null $parameter = null): string` | JSONL export. **Throws** `TypesenseCollectionNotFoundException`. |

**Filter inputs** (`updateBy`, `deleteBy`, `all`, `export`): a raw expression string (`'status:=active'`), one `QueryFilter`, or a list of `QueryFilter` objects. Filters are compiled by `TypesenseQueryTransformer::toFilterExpression()` (see [Queries](queries.md)).

**`multiSearch`**

```php
$results = $documents->multiSearch(
  [
    (new Query('users'))->search(new QuerySearch('john'))->queryBy('username'),
    (new Query('products'))->search(new QuerySearch('hat'))->queryBy('title'),
  ],
  common: (new QueryParameter())->merge(['limit' => 10]),
  union: false
);
```

Each `Query` keeps its own collection; `$common` is a [`QueryParameter`](queries.md) bag whose entries are sent as URL parameters for every search (`toArray()` returns them without defaults, and keys are limited to `QueryParameterEnum` values); `union: true` merges all hits into one ranked list. An empty list or a non-`Query` entry throws `QueryProcessingException`.

---

# `Yb\Typesense\Data\Query\DocumentImportParameter`

Options for a bulk import.

```php
public function __construct(
  DocumentImportActionEnum $action = DocumentImportActionEnum::UPSERT,
  int $batchSize = 500,                                        // >= 1
  bool $returnId = false,                                       // echo ids in the response
  bool $returnDoc = false,                                      // echo indexed documents
  ?DocumentImportDirtyValuesEnum $dirtyValues = null           // mismatched-type behavior
)
```

**Throws:** `QueryProcessingException` when `batchSize < 1` (also from `setBatchSize()`).

| Method | Signature |
|---|---|
| `getAction` / `setAction` | `getAction(): DocumentImportActionEnum` / `setAction(DocumentImportActionEnum $action): self` |
| `getBatchSize` / `setBatchSize` | `getBatchSize(): int` / `setBatchSize(int $batchSize): self` |
| `getReturnId` / `setReturnId` | `getReturnId(): bool` / `setReturnId(bool $returnId): self` |
| `getReturnDoc` / `setReturnDoc` | `getReturnDoc(): bool` / `setReturnDoc(bool $returnDoc): self` |
| `getDirtyValues` / `setDirtyValues` | `getDirtyValues(): ?DocumentImportDirtyValuesEnum` / `setDirtyValues(?DocumentImportDirtyValuesEnum $dirtyValues): self` |
| `toArray` | `toArray(): array` — `action` and `batch_size` always; `return_id`, `return_doc`, `dirty_values` only when set |

```php
$parameter = new DocumentImportParameter(
  action: DocumentImportActionEnum.EMPLACE,
  batchSize: 100,
  dirtyValues: DocumentImportDirtyValuesEnum::COERCE_OR_DROP
);

$parameter->toArray();
// ['action' => 'emplace', 'batch_size' => 100, 'dirty_values' => 'coerce_or_drop']
```

---

# `Yb\Typesense\Data\Query\DocumentExportParameter`

Options for an export.

```php
public function __construct(
  QueryFilter|array|string|null $filterBy = null,  // raw expression, one filter or a list
  array $includeFields = [],                      // list<string>
  array $excludeFields = []                       // list<string>
)
```

**Throws:** `QueryProcessingException` for a whitespace-only filter string, an invalid filter field/list, or a non-string/empty field name.

| Method | Signature |
|---|---|
| `getFilterBy` / `setFilterBy` | `getFilterBy(): QueryFilter\|array\|string\|null` / `setFilterBy(QueryFilter\|array\|string\|null $filterBy): self` (empty string clears it) |
| `getIncludeFields` / `setIncludeFields` | `getIncludeFields(): array` / `setIncludeFields(array $includeFields): self` |
| `getExcludeFields` / `setExcludeFields` | `getExcludeFields(): array` / `setExcludeFields(array $excludeFields): self` |
| `toArray` | `toArray(): array` — omits empty values; `filter_by` stays as given (the repository compiles filter objects) |

```php
$parameter = new DocumentExportParameter(filterBy: 'status:=active', includeFields: ['id', 'title']);

$parameter->toArray();
// ['filter_by' => 'status:=active', 'include_fields' => 'id,title']

// A filter object or list works too; the document repository compiles it.
$parameter = new DocumentExportParameter(
  filterBy: [new QueryFilter('status', 'active', QueryFilterTypeEnum::EXACT)]
);

$typesense->repository()->document()->all('products', $parameter);
```

---

# `Yb\Typesense\Enums\Document\DocumentImportActionEnum`

Action applied to every document of an import.

| Case | Value | Behavior |
|---|---|---|
| `CREATE` | `create` | Create only; an existing id fails. |
| `UPDATE` | `update` | Partial update; a missing id fails. |
| `UPSERT` | `upsert` | Create when missing, otherwise replace. |
| `EMPLACE` | `emplace` | Create when missing, otherwise merge fields. |

> `delete` is intentionally absent: the Typesense server rejects it as an import action. Use `delete()` / `deleteBy()` on the repository instead.

---

# `Yb\Typesense\Enums\Document\DocumentImportDirtyValuesEnum`

Mismatched field-type behavior (`dirty_values`).

| Case | Value | Behavior |
|---|---|---|
| `COERCE_OR_REJECT` | `coerce_or_reject` | Coerce, reject the write if coercion fails. |
| `COERCE_OR_DROP` | `coerce_or_drop` | Coerce, drop the field if coercion fails. |
| `DROP` | `drop` | Drop the mismatched field, index the rest. |
| `REJECT` | `reject` | Reject the whole document. |

---

# `Yb\Typesense\Exceptions\Document\TypesenseDocumentNotFoundException`

```php
public function __construct(string $collectionName, string $documentId, ?Throwable $previous = null)
```

Extends `Typesense\Exceptions\ObjectNotFound` (code `404`). Accessors: `getCollectionName(): string`, `getDocumentId(): string`.

```php
try {
  $documents->findOrFail('users', 'missing');
} catch (TypesenseDocumentNotFoundException $exception) {
  $exception->getDocumentId(); // "missing"
}
```

Next: [Queries](queries.md) · [Validation and transformation](validation-and-transformation.md)
