# TypesenseDocumentRepository

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Repositories\TypesenseDocumentRepository</span>
  <span class="doc-kind-pill">Repository</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="documents.md">Documents</a> guide.</p>
</div>

Handles all document operations against Typesense: search, raw search, multi-search, single CRUD, bulk update/delete by filter, truncate, JSONL import, and export.

## `__construct`

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `TypesenseCollectionRepository` | *required* | Collection repository (shared existence cache & connection) |
| `$transformer` | `?TypesenseTransformer` | `null` | Optional master transformer override |

## `transformer` & `setTransformer` *(Shared)*

<div class="shared-ref">
  <span class="shared-ref-badge">Shared Method</span>
  <span><code>transformer():</code> <code>TypesenseTransformer</code> and <code>setTransformer(TypesenseTransformer): self</code> follow the same contract documented on</span>
  <a href="typesense.md#transformer">Typesense::transformer()</a>
  <span>and</span>
  <a href="typesense.md#settransformer">Typesense::setTransformer()</a>.
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="documents.md">Documents</a> guide.</p>
</div>

## `search`

Compiles a `Query` via `TypesenseQueryTransformer::toSearchParams()` and delegates to `searchRaw()`. Throws `TypesenseCollectionNotFoundException` if the collection does not exist, or `QueryProcessingException` if query validation fails.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$query` | `Query` | *required* | Fluent search query (carries target collection name) |

## `searchRaw`

Executes a search directly with a raw Typesense parameter array. Useful when passing new Typesense parameters not yet modeled on `Query`.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `string` | *required* | Target collection name |
| `$params` | `array` | *required* | Raw Typesense search parameters |

## `multiSearch`

Runs multiple `Query` objects in one HTTP request (`POST /multi_search`). When `$union` is `true`, Typesense merges all hits into a single ranked result set.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$queries` | `array<int, Query>` | *required* | One query per search request |
| `$common` | `?QueryParameter` | `null` | Shared URL query parameters for every search |
| `$union` | `bool` | `false` | Merge all results into one ranked hit list |

## `find`

Retrieves a single document by ID, converting document-level 404 (`Typesense\Exceptions\ObjectNotFound`) into `null`. A missing collection **still throws** `TypesenseCollectionNotFoundException`.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `string` | *required* | Target collection name |
| `$id` | `string` | *required* | Document ID |

## `findOrFail`

Calls `find()` and throws `TypesenseDocumentNotFoundException` if the document does not exist.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `string` | *required* | Target collection name |
| `$id` | `string` | *required* | Document ID |

## `all`

Calls `export()` and JSON-decodes every JSONL line into a PHP array. Returns `[]` for an empty export. Throws `\JsonException` on malformed JSON.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `string` | *required* | Target collection name |
| `$parameter` | `DocumentExportParameter\|QueryFilter\|array\|null` | `null` | Optional export options or filter(s) |

## `create`

Indexes a new document. Fails at Typesense if the `id` already exists.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `string` | *required* | Target collection name |
| `$document` | `array` | *required* | Document fields |

## `upsert`

Creates a document when missing, or replaces the existing document with the same `id`.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `string` | *required* | Target collection name |
| `$document` | `array` | *required* | Document fields |

## `update`

Partially updates a single document by ID, merging only the given fields.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `string` | *required* | Target collection name |
| `$id` | `string` | *required* | Document ID |
| `$document` | `array` | *required* | Fields to merge |

## `updateBy`

Partially updates every document matching a raw filter expression, single `QueryFilter`, or array of `QueryFilter` instances.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `string` | *required* | Target collection name |
| `$document` | `array` | *required* | Fields to merge |
| `$filterBy` | `string\|QueryFilter\|array<int, QueryFilter>` | *required* | Filter selector |

## `delete`

Deletes a single document by ID.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `string` | *required* | Target collection name |
| `$id` | `string` | *required* | Document ID |

## `deleteBy`

Deletes every document matching a filter expression, `QueryFilter`, or list of `QueryFilter` objects.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `string` | *required* | Target collection name |
| `$filterBy` | `string\|QueryFilter\|array<int, QueryFilter>` | *required* | Filter selector |

## `truncate`

Deletes **every** document in the collection while keeping its schema intact (`['truncate' => true]`).

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `string` | *required* | Target collection name |

## `import`

Imports documents in bulk. Passing an empty array `[]` is a safe no-op returning `[]` (avoids SDK JSON decode failure on empty response). Defaults to `new DocumentImportParameter()` (`upsert`, batch size `500`).

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `string` | *required* | Target collection name |
| `$documents` | `array` | *required* | Documents to import |
| `$parameter` | `?DocumentImportParameter` | `null` | Import action, batch size, echo & dirty value options |

## `export`

Exports matching documents as a raw **JSONL** string. Accepts a `DocumentExportParameter`, a single `QueryFilter`, a list of `QueryFilter` objects, or `null`.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `string` | *required* | Target collection name |
| `$parameter` | `DocumentExportParameter\|QueryFilter\|array\|null` | `null` | Export options or filter input |

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `TypesenseCollectionRepository` `$collection`, `?TypesenseTransformer` `$transformer = null` | `void` |
| `setTransformer` *(shared)* | `TypesenseTransformer` `$transformer` | `self` |
| `transformer` *(shared)* | — | `TypesenseTransformer` |
| `search` | `Query` `$query` | `array` |
| `searchRaw` | `string` `$collection`, `array` `$params` | `array` |
| `multiSearch` | `array<int, Query>` `$queries`, `?QueryParameter` `$common = null`, `bool` `$union = false` | `array<string, mixed>` |
| `find` | `string` `$collection`, `string` `$id` | `array\|null` |
| `findOrFail` | `string` `$collection`, `string` `$id` | `array` |
| `all` | `string` `$collection`, `DocumentExportParameter\|QueryFilter\|array\|null` `$parameter = null` | `array<int, array<string, mixed>>` |
| `create` | `string` `$collection`, `array` `$document` | `array` |
| `upsert` | `string` `$collection`, `array` `$document` | `array` |
| `update` | `string` `$collection`, `string` `$id`, `array` `$document` | `array` |
| `updateBy` | `string` `$collection`, `array` `$document`, `string\|QueryFilter\|array<int, QueryFilter>` `$filterBy` | `array` |
| `delete` | `string` `$collection`, `string` `$id` | `array` |
| `deleteBy` | `string` `$collection`, `string\|QueryFilter\|array<int, QueryFilter>` `$filterBy` | `array` |
| `truncate` | `string` `$collection` | `array` |
| `import` | `string` `$collection`, `array` `$documents`, `?DocumentImportParameter` `$parameter = null` | `mixed` |
| `export` | `string` `$collection`, `DocumentExportParameter\|QueryFilter\|array\|null` `$parameter = null` | `string` |
