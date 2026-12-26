# QueryFilterConditionEnum

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Enums\Query\QueryFilterConditionEnum</span>
  <span class="doc-kind-pill">string Enum</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="queries.md">Queries</a> guide.</p>
</div>

Logical operator joining consecutive `QueryFilter` fragments inside `filter_by`.

## Cases

| Case | Value | `toQueryString()` | Description |
|---|---|---|---|
| `AND` | `'and'` | `'&&'` | Both fragments must match |
| `OR` | `'or'` | `'||'` | Either fragment may match |

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `toQueryString` | — | `string` |
