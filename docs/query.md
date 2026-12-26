# Query

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Data\Query\Query</span>
  <span class="doc-kind-pill">Fluent Query Builder</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="queries.md">Queries</a> guide.</p>
</div>

Fluent builder for Typesense search queries targeting a single collection. Stores all options inside a `QueryParameter` bag and delegates validation to `TypesenseQueryValidator`. See the [Query Compilation Pipeline](queries.md#complex-query-compilation-flow).

## `__construct`, `getCollectionName`, `getParameters`

Creates a query targeting `$collection`. `getCollectionName()` returns the target collection name; `getParameters()` returns the underlying `QueryParameter` bag.

## `search`

Sets the full-text term (`q`) and prefix mode (`prefix`) via `QuerySearch`. Throws `QueryProcessingException` if invalid.

## `queryBy` & `queryByWeights`

`queryBy()` appends field names in priority order (deduplicated). `queryByWeights()` sets relative weights (`0`–`127`) matching `query_by` one-to-one.

## `filterBy`

Appends a cloned `QueryFilter` (caller object is never mutated) and validates the list.

## `include` & `with`

`include()` appends a cloned `QueryInclude`. `with()` validates one or more `QueryRelation` objects and appends each via `QueryRelation::toInclude()`.

## `sortBy`

Appends a cloned `QuerySort` rule (tie-breaking order; max **3** rules). Throws `QueryProcessingException` if exceeding 3.

## `paginate`, `limit`, `offset`

`paginate()` configures `page` & `per_page` (`1`–`250`) and **removes** `limit` / `offset`. Conversely, `limit()` or `offset()` **removes** `paginate`.

## `excludeFields`

Merges and deduplicates field names to omit from each hit (`exclude_fields`).

## Highlighting Methods

All highlighting options compile directly into their corresponding Typesense parameters:

## Grouping Methods

Groups hits by faceted field(s):

## `when`

Conditionally runs `$callback($this, $condition)` when `$condition` is truthy without breaking fluent chaining.

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `string` `$collection` | `void` |
| `getCollectionName` | — | `string` |
| `getParameters` | — | `QueryParameter` |
| `search` | `QuerySearch` `$search` | `self` |
| `filterBy` | `QueryFilter` `$filter` | `self` |
| `include` | `QueryInclude` `$include` | `self` |
| `with` | `QueryRelation` `...$relations` | `self` |
| `sortBy` | `QuerySort` `$sort` | `self` |
| `limit` | `int` `$limit` | `self` |
| `offset` | `int` `$offset` | `self` |
| `paginate` | `QueryPaginate` `$paginate` | `self` |
| `queryBy` | `array<int, string>\|string` `$field` | `self` |
| `queryByWeights` | `array<int, int>\|string` `$weights` | `self` |
| `excludeFields` | `array<int, string>\|string` `$field` | `self` |
| `highlightFields` | `array<int, string>\|string` `$field` | `self` |
| `highlightFullFields` | `array<int, string>\|string` `$field` | `self` |
| `highlightAffixNumTokens` | `int` `$tokens` | `self` |
| `highlightStartTag` | `string` `$tag` | `self` |
| `highlightEndTag` | `string` `$tag` | `self` |
| `snippetThreshold` | `int` `$threshold` | `self` |
| `enableHighlightV1` | `bool` `$enable = true` | `self` |
| `groupBy` | `array<int, string>\|string` `$field` | `self` |
| `groupLimit` | `int` `$limit = 3` | `self` |
| `groupMissingValues` | `bool` `$missingValues = true` | `self` |
| `groupMaxCandidates` | `int` `$candidates` | `self` |
| `when` | `mixed` `$condition`, `callable(self, mixed): mixed` `$callback` | `self` |
