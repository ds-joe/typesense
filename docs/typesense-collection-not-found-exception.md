# TypesenseCollectionNotFoundException

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Exceptions\Schema\TypesenseCollectionNotFoundException</span>
  <span class="doc-kind-pill">Exception · HTTP 404</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="validation-and-transformation.md">Validation & Transformation</a> guide.</p>
</div>

Extends `Typesense\Exceptions\ObjectNotFound` with HTTP status code `404`. Thrown when accessing, retrieving, updating, cloning (as source), deleting, or querying documents in a missing collection.

## `__construct`

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collectionName` | `string` | *required* | Name of the missing collection |
| `$previous` | `?Throwable` | `null` | Optional previous exception |

Message format: `` Typesense collection `{name}` does not exist. ``

## `getCollectionName`

Returns the name of the collection that triggered the exception. *(Canonical documentation for `getCollectionName(): string` shared by `TypesenseCollectionAlreadyExistsException` and `TypesenseDocumentNotFoundException`.)*

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `string` `$collectionName`, `?Throwable` `$previous = null` | `void` |
| `getCollectionName` | — | `string` |
