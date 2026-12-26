# QueryPaginate

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Data\Query\QueryPaginate</span>
  <span class="doc-kind-pill">Query DTO</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="queries.md">Queries</a> guide.</p>
</div>

Value object for page-based pagination (`per_page` and 1-based `page`). Validated by `TypesenseQueryValidator::validatePagination()` when added to a `Query` (`per_page` must be `1`–`250`, `page >= 1`).

## `__construct`

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$perPage` | `int` | `10` | Hits per page (`1`–`250`) |
| `$page` | `int` | `1` | 1-based page number (`>= 1`) |

## `toArray`

**Expected output:**

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `int` `$perPage = 10`, `int` `$page = 1` | `void` |
| `setPerPage` / `getPerPage` | `int` `$perPage` / `—` | `self` / `int` |
| `setPage` / `getPage` | `int` `$page` / `—` | `self` / `int` |
| `toArray` | — | `array{page: int, per_page: int}` |
