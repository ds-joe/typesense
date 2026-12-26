# DocumentExportParameter

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Data\Query\DocumentExportParameter</span>
  <span class="doc-kind-pill">Export DTO</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="documents.md">Documents</a> guide.</p>
</div>

Options for `TypesenseDocumentRepository::export()` and `TypesenseDocumentRepository::all()`. Filter objects are validated immediately and compiled to a `filter_by` string by the document repository prior to the request.

## `__construct`

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$filterBy` | `QueryFilter\|array<int, QueryFilter>\|string\|null` | `null` | Optional filter input (blank strings throw) |
| `$includeFields` | `array<int, string>` | `[]` | Fields to include |
| `$excludeFields` | `array<int, string>` | `[]` | Fields to exclude |

## `toArray`

Omits empty values and joins field lists with commas.

**Expected output:**

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `QueryFilter\|array<int, QueryFilter>\|string\|null` `$filterBy = null`, `array<int, string>` `$includeFields = []`, `array<int, string>` `$excludeFields = []` | `void` |
| `getFilterBy` / `setFilterBy` | `—` / `QueryFilter\|array<int, QueryFilter>\|string\|null` `$filterBy` | `QueryFilter\|array\|string\|null` / `self` |
| `getIncludeFields` / `setIncludeFields` | `—` / `array<int, string>` `$includeFields` | `list<string>` / `self` |
| `getExcludeFields` / `setExcludeFields` | `—` / `array<int, string>` `$excludeFields` | `list<string>` / `self` |
| `toArray` | — | `array<string, mixed>` |
