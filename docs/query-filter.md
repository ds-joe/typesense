# QueryFilter

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Data\Query\QueryFilter</span>
  <span class="doc-kind-pill">Query DTO</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="queries.md">Queries</a> guide.</p>
</div>

Value object representing one `filter_by` fragment (`field`, `value`, `QueryFilterTypeEnum`, and `QueryFilterConditionEnum`). Field names are trimmed on assignment and validated when added to a `Query` or rendered by `TypesenseQueryTransformer::toFilterExpression()`.

## AND / OR Precedence Grouping

When multiple `QueryFilter` instances are combined, `AND` binds tighter than `OR`. Multi-fragment `AND` groups are automatically wrapped in parentheses:

## `__construct`

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$field` | `string` | *required* | Field name (trimmed; letters, digits, `_`, `.`, `$`, `-`) |
| `$value` | `string\|int\|float\|bool\|array<int\|float\|string>` | *required* | Filter value(s) |
| `$type` | `QueryFilterTypeEnum` | `QueryFilterTypeEnum::DEFAULT` | Operator shape |
| `$condition` | `QueryFilterConditionEnum` | `QueryFilterConditionEnum::AND` | Logical operator joining to previous filter |

## Getters & Setters

Each property exposes a getter and fluent setter: `getField()` / `setField()`, `getValue()` / `setValue()`, `getType()` / `setType()`, and `getCondition()` / `setCondition()`.

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `string` `$field`, `string\|int\|float\|bool\|array<int\|float\|string>` `$value`, `QueryFilterTypeEnum` `$type = QueryFilterTypeEnum::DEFAULT`, `QueryFilterConditionEnum` `$condition = QueryFilterConditionEnum::AND` | `void` |
| `getField` / `setField` | `—` / `string` `$field` | `string` / `self` |
| `getValue` / `setValue` | `—` / `string\|int\|float\|bool\|array<int\|float\|string>` `$value` | `string\|int\|float\|bool\|array` / `self` |
| `getType` / `setType` | `—` / `QueryFilterTypeEnum` `$type` | `QueryFilterTypeEnum` / `self` |
| `getCondition` / `setCondition` | `—` / `QueryFilterConditionEnum` `$condition` | `QueryFilterConditionEnum` / `self` |
