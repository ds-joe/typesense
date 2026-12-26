# TypesenseQueryTransformer

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Transformers\TypesenseQueryTransformer</span>
  <span class="doc-kind-pill">Transformer</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="validation-and-transformation.md">Validation & Transformation</a> guide.</p>
</div>

Compiles the fluent `Query` builder and its DTOs into the flat associative arrays and expression strings expected by Typesense's search and multi-search endpoints. Every stored value is validated via `TypesenseQueryValidator` before formatting.

## `toSearchParams`

Compiles a full `Query` into a Typesense search parameter array. Defaults `q` to `'*'` if unset, enforces `query_by` for non-wildcard queries, expands `QueryPaginate` into `page` and `per_page`, and validates every option.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$query` | `Query` | *required* | Query to compile |

**Expected output:**

## `toMultiSearchParams`

Compiles a non-empty list of `Query` instances into the `searches` payload list for `POST /multi_search`, injecting each query's `collection` name.

**Expected output:**

## `toSearchExpression`

Renders a `QuerySearch` into `q` and optional `prefix`. Wildcards (`''` or `'*'`) omit `prefix`. Per-field mode lists render as comma-separated `'true,false'`.

**Expected output:**

## `toFilterExpression`

Accepts a raw string, single `QueryFilter`, or `array<int, QueryFilter>`. Quotes unsafe strings in backticks, rejects backticks or control characters (`QueryProcessingException`), and groups `AND` runs inside parentheses when joined with `OR`.

**Expected output:**

## `toSortExpression`

Joins validated `QuerySort` rules into comma-separated `field:direction` strings in tie-breaking order.

## `toIncludeExpression`

Joins `QueryInclude` entries with commas, merging `QueryIncludeStrategyEnum` inside parentheses for joined selectors (`$collection(fields, strategy:...)`).

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `toSearchParams` | `Query` `$query` | `array<string, mixed>` |
| `toMultiSearchParams` | `array<int, Query>` `$queries` | `array<int, array<string, mixed>>` |
| `toSearchExpression` | `QuerySearch` `$search` | `array<string, mixed>` |
| `toFilterExpression` | `string\|QueryFilter\|array<int, QueryFilter>` `$filter` | `string` |
| `toSortExpression` | `array<int, QuerySort>` `$sorts` | `string` |
| `toIncludeExpression` | `array<int, QueryInclude>` `$includes` | `string` |
