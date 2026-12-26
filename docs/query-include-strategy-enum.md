# QueryIncludeStrategyEnum

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Enums\Query\QueryIncludeStrategyEnum</span>
  <span class="doc-kind-pill">string Enum</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="relationships.md">Relationships</a> guide.</p>
</div>

Controls how joined collection fields are merged into each search hit (`QueryInclude` and `QueryRelation`). See the [Merge Strategies Diagram](relationships.md#3-merge-strategies-visualized).

## Cases

| Case | Value | `toQueryString()` | Description |
|---|---|---|---|
| `MERGE` | `'merge'` | `'strategy:merge'` | Flatten joined fields onto parent hit |
| `NEST` | `'nest'` | `'strategy:nest'` | Nest joined document under collection name |
| `NEST_ARRAY` | `'nest_array'` | `'strategy:nest_array'` | Nest joined documents as array under collection name |

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `toQueryString` | — | `string` |
