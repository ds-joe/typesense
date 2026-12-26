# DocumentImportParameter

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Data\Query\DocumentImportParameter</span>
  <span class="doc-kind-pill">Import DTO</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="documents.md">Documents</a> guide.</p>
</div>

Configures bulk document imports sent via `TypesenseDocumentRepository::import()`. Validates `batchSize >= 1` using `TypesenseQueryValidator::validateBatchSize()` (throws `QueryProcessingException`).

## `__construct`

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$action` | `DocumentImportActionEnum` | `DocumentImportActionEnum::UPSERT` | Action per imported doc |
| `$batchSize` | `int` | `500` | Documents per HTTP request (`>= 1`) |
| `$returnId` | `bool` | `false` | Echo each document's `id` in response |
| `$returnDoc` | `bool` | `false` | Echo each indexed document in response |
| `$dirtyValues` | `?DocumentImportDirtyValuesEnum` | `null` | Handling for mismatched field types |

## `toArray`

Always emits `action` and `batch_size`; emits `return_id`, `return_doc`, and `dirty_values` only when non-default.

**Expected output:**

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `DocumentImportActionEnum` `$action = UPSERT`, `int` `$batchSize = 500`, `bool` `$returnId = false`, `bool` `$returnDoc = false`, `?DocumentImportDirtyValuesEnum` `$dirtyValues = null` | `void` |
| `getAction` / `setAction` | `—` / `DocumentImportActionEnum` `$action` | `DocumentImportActionEnum` / `self` |
| `getBatchSize` / `setBatchSize` | `—` / `int` `$batchSize` | `int` / `self` |
| `getReturnId` / `setReturnId` | `—` / `bool` `$returnId` | `bool` / `self` |
| `getReturnDoc` / `setReturnDoc` | `—` / `bool` `$returnDoc` | `bool` / `self` |
| `getDirtyValues` / `setDirtyValues` | `—` / `?DocumentImportDirtyValuesEnum` `$dirtyValues` | `?DocumentImportDirtyValuesEnum` / `self` |
| `toArray` | — | `array<string, mixed>` |
