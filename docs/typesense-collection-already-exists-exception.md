# TypesenseCollectionAlreadyExistsException

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Exceptions\Schema\TypesenseCollectionAlreadyExistsException</span>
  <span class="doc-kind-pill">Exception · HTTP 409</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="validation-and-transformation.md">Validation & Transformation</a> guide.</p>
</div>

Extends `Typesense\Exceptions\ObjectAlreadyExists` with HTTP status code `409`. Thrown by `TypesenseCollectionRepository::create()` or `clone()` when the target collection already exists.

## `__construct`

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collectionName` | `string` | *required* | Name of the existing collection |
| `$previous` | `?Throwable` | `null` | Optional previous exception |

Message format: `` Typesense collection `{name}` already exists. ``

## `getCollectionName` *(Shared)*

<div class="shared-ref">
  <span class="shared-ref-badge">Shared Method</span>
  <span>Returns the conflicting collection name. See</span>
  <a href="typesense-collection-not-found-exception.md#getcollectionname">TypesenseCollectionNotFoundException::getCollectionName()</a>.
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="validation-and-transformation.md">Validation & Transformation</a> guide.</p>
</div>

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `string` `$collectionName`, `?Throwable` `$previous = null` | `void` |
| `getCollectionName` *(shared)* | — | `string` |
