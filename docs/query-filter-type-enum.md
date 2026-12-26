# QueryFilterTypeEnum

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Enums\Query\QueryFilterTypeEnum</span>
  <span class="doc-kind-pill">string Enum</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="queries.md">Queries</a> guide.</p>
</div>

Defines the operator shape of a single `QueryFilter` fragment.

## Cases

| Case | Value | `operator()` | `isComparison()` | Rendered Example |
|---|---|---|---|---|
| `DEFAULT` | `'default'` | `':'` | `false` | `title:key*` |
| `EXACT` | `'exact'` | `':='` | `false` | `status:=active` |
| `RANGE` | `'range'` | `':'` | `false` | `price:[50..200]` |
| `IN` | `'in'` | `':'` | `false` | `category:[a,b]` |
| `NOT_EQUAL` | `'not_equal'` | `':!='` | `false` | `status:!=draft` |
| `NOT` | `'not'` | `':!'` | `false` | `title:!used` |
| `GREATER_THAN` | `'greater_than'` | `':>'` | `true` | `price:>50` |
| `GREATER_THAN_OR_EQUAL` | `'greater_than_or_equal'` | `':>='` | `true` | `price:>=50` |
| `LESS_THAN` | `'less_than'` | `':<'` | `true` | `price:<200` |
| `LESS_THAN_OR_EQUAL` | `'less_than_or_equal'` | `':<='` | `true` | `price:<=200` |

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `operator` | — | `string` |
| `isComparison` | — | `bool` |
