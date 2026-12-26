# QueryInclude

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Data\Query\QueryInclude</span>
  <span class="doc-kind-pill">Query DTO</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="relationships.md">Relationships</a> guide.</p>
</div>

Value object for one `include_fields` entry — either a root field (or `*`) or a joined selector (`$countries(name)`) with an optional `QueryIncludeStrategyEnum`.

Formatting rules live in `TypesenseQueryTransformer::toIncludeExpression()`.

## `__construct`

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$field` | `string` | *required* | Field name, `*`, or joined selector (trimmed) |
| `$strategy` | `?QueryIncludeStrategyEnum` | `null` | Optional merge strategy for joined selectors |

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `string` `$field`, `?QueryIncludeStrategyEnum` `$strategy = null` | `void` |
| `getField` / `setField` | `—` / `string` `$field` | `string` / `self` |
| `getStrategy` / `setStrategy` | `—` / `?QueryIncludeStrategyEnum` `$strategy` | `QueryIncludeStrategyEnum\|null` / `self` |
