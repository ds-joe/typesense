# QuerySort

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Data\Query\QuerySort</span>
  <span class="doc-kind-pill">Query DTO</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="queries.md">Queries</a> guide.</p>
</div>

Represents a single `sort_by` rule (`field` + `QuerySortTypeEnum` direction). Typesense allows up to **3** sort rules per query (enforced by `TypesenseQueryValidator::validateSorts()`).

## `__construct`

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$field` | `string` | *required* | Field to sort on (trimmed) |
| `$type` | `QuerySortTypeEnum` | `QuerySortTypeEnum::ASC` | Sort direction (`ASC` or `DESC`) |

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `string` `$field`, `QuerySortTypeEnum` `$type = QuerySortTypeEnum::ASC` | `void` |
| `getField` / `setField` | `—` / `string` `$field` | `string` / `self` |
| `getType` / `setType` | `—` / `QuerySortTypeEnum` `$type` | `QuerySortTypeEnum` / `self` |
