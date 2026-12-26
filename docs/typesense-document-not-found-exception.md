# TypesenseDocumentNotFoundException

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Exceptions\Document\TypesenseDocumentNotFoundException</span>
  <span class="doc-kind-pill">Exception · HTTP 404</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="validation-and-transformation.md">Validation & Transformation</a> guide.</p>
</div>

Extends `Typesense\Exceptions\ObjectNotFound` with HTTP status code `404`. Thrown by `TypesenseDocumentRepository::findOrFail()` when the collection exists but the document ID does not.

## `__construct`

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collectionName` | `string` | *required* | Collection searched |
| `$documentId` | `string` | *required* | Missing document ID |
| `$previous` | `?Throwable` | `null` | Optional previous exception |

Message format: `` Typesense document `{id}` does not exist in collection `{collection}`. ``

## `getCollectionName` *(Shared)*

<div class="shared-ref">
  <span class="shared-ref-badge">Shared Method</span>
  <span>Returns the collection name. See</span>
  <a href="typesense-collection-not-found-exception.md#getcollectionname">TypesenseCollectionNotFoundException::getCollectionName()</a>.
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="validation-and-transformation.md">Validation & Transformation</a> guide.</p>
</div>

## `getDocumentId`

Returns the missing document ID that triggered the exception.

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `string` `$collectionName`, `string` `$documentId`, `?Throwable` `$previous = null` | `void` |
| `getCollectionName` *(shared)* | — | `string` |
| `getDocumentId` | — | `string` |
