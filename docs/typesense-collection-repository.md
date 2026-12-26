# TypesenseCollectionRepository

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Repositories\TypesenseCollectionRepository</span>
  <span class="doc-kind-pill">Repository</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="collections.md">Collections</a> guide.</p>
</div>

The only layer that calls Typesense's `/collections` endpoints. Maintains an internal existence cache keyed by collection name, updated automatically on `create()` and `delete()` and `clone()`.

## `__construct`

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$connection` | `Connection` | *required* | Connection manager used to reach Typesense |

## `connection` *(Shared)*

<div class="shared-ref">
  <span class="shared-ref-badge">Shared Method</span>
  <span>Returns the active <code>Connection</code> instance. See</span>
  <a href="typesense.md#connection">Typesense::connection()</a>
  <span>for full documentation.</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="collections.md">Collections</a> guide.</p>
</div>

## `collection`

Verifies the collection exists (via cached `exists()`), then returns the lightweight client-side `Typesense\Collection` handle. Throws `TypesenseCollectionNotFoundException` if missing.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$name` | `string` | *required* | Target collection name |

**Expected output:**

## `get`

Resolves the collection handle via `collection($name)` and calls `retrieve()` to fetch its full schema definition from Typesense. Throws `TypesenseCollectionNotFoundException` if missing.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$name` | `string` | *required* | Collection name to inspect |

## `create`

Creates a collection from a `Collection` schema object. Throws `TypesenseCollectionAlreadyExistsException` if a collection with that name already exists. Marks the internal cache entry `true` on success.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `Collection` | *required* | Schema to create |

## `update`

Applies field additions, changes, and drops to a live collection via `PATCH`, preserving existing documents. Verifies existence first (`TypesenseCollectionNotFoundException`).

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$name` | `string` | *required* | Target collection name |
| `$alterations` | `CollectionAlteration` | *required* | Ordered field changes to apply |

## `delete`

Verifies the collection exists, deletes it and all its documents, and removes its entry from the internal existence cache. Throws `TypesenseCollectionNotFoundException` if missing.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$name` | `string` | *required* | Collection name to delete |

## `clone`

Clones a collection's schema, synonyms, and overrides using Typesense's `src_name` option. Copies documents only when `$copyDocuments` is `true`. Throws `TypesenseCollectionNotFoundException` if `$source` is missing, or `TypesenseCollectionAlreadyExistsException` if `$target` already exists.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$source` | `string` | *required* | Source collection to clone |
| `$target` | `string` | *required* | New collection name |
| `$copyDocuments` | `bool` | `false` | Whether to copy existing documents |

## `list`

Returns collection summaries with **client-side** pagination and top-level field exclusion (because `typesense-php` `6.1` does not forward query parameters on the list endpoint). Validates via `TypesenseSchemaValidator::validateListPagination()` (throws `\InvalidArgumentException` on negative offset/limit).

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$offset` | `int` | `0` | Number of collections to skip (`>= 0`) |
| `$limit` | `?int` | `null` | Max collections to return (`null` = all) |
| `$excludeFields` | `array<int, string>` | `[]` | Top-level keys to strip (e.g. `['fields']`) |

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `Connection` `$connection` | `void` |
| `connection` *(shared)* | — | `Connection` |
| `collection` | `string` `$name` | `Typesense\Collection` |
| `get` | `string` `$name` | `array<string, mixed>` |
| `create` | `Collection` `$collection` | `mixed` |
| `update` | `string` `$name`, `CollectionAlteration` `$alterations` | `array<string, mixed>` |
| `delete` | `string` `$name` | `array<string, mixed>` |
| `clone` | `string` `$source`, `string` `$target`, `bool` `$copyDocuments = false` | `array<string, mixed>` |
| `list` | `int` `$offset = 0`, `?int` `$limit = null`, `array<int, string>` `$excludeFields = []` | `array<int, array<string, mixed>>` |
