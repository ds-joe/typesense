# QueryRelation

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Data\Query\QueryRelation</span>
  <span class="doc-kind-pill">final Query DTO</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="relationships.md">Relationships</a> guide.</p>
</div>

Models one related collection to load into search hits (`$collection(fields)`), consumed by `Query::with()`. See the [Relationships Guide](relationships.md) for schema & merge strategy diagrams.

## `__construct`

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `string` | *required* | Related collection name (trimmed) |
| `$fields` | `array<int, string>\|string` | `'*'` | Field list or `'*'` for all fields |
| `$strategy` | `?QueryIncludeStrategyEnum` | `null` | Optional merge strategy (`MERGE`, `NEST`, `NEST_ARRAY`) |

## `toSelector`

Renders `$collection(fields)` **without** the strategy.

## `toInclude`

Converts this relation into a `QueryInclude` carrying both the rendered selector and `$strategy`.

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `string` `$collection`, `array<int, string>\|string` `$fields = '*'`, `?QueryIncludeStrategyEnum` `$strategy = null` | `void` |
| `getCollection` / `setCollection` | `—` / `string` `$collection` | `string` / `self` |
| `getFields` / `setFields` | `—` / `array<int, string>\|string` `$fields` | `array<int, string>\|string` / `self` |
| `getStrategy` / `setStrategy` | `—` / `?QueryIncludeStrategyEnum` `$strategy` | `?QueryIncludeStrategyEnum` / `self` |
| `toSelector` | — | `string` |
| `toInclude` | — | `QueryInclude` |
