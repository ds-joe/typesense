# QuerySearch

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Data\Query\QuerySearch</span>
  <span class="doc-kind-pill">Query DTO</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="queries.md">Queries</a> guide.</p>
</div>

Value object holding the search term (`q`) and token matching mode (`QuerySearchTypeEnum` or per-field list), which `TypesenseQueryTransformer::toSearchExpression()` maps to Typesense's `prefix` flag.

## `__construct`

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$term` | `string` | `'*'` | Search text (trimmed; `'*'` browses all documents) |
| `$type` | `QuerySearchTypeEnum\|array<int, QuerySearchTypeEnum>` | `QuerySearchTypeEnum::DEFAULT` | `DEFAULT` (`prefix: true`), `EXACT` (`prefix: false`), or per-field list |

## Getters, Setters & `isWildcard`

- `setTerm(string $term): self` *(trims whitespace)*
- `getTerm(): string`
- `setType(QuerySearchTypeEnum|array $type): self` *(re-indexes lists)*
- `getType(): QuerySearchTypeEnum|array`
- `isWildcard(): bool` *(returns `true` for `''` or `'*'`)*

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `string` `$term = '*'`, `QuerySearchTypeEnum\|array<int, QuerySearchTypeEnum>` `$type = QuerySearchTypeEnum::DEFAULT` | `void` |
| `setTerm` | `string` `$term` | `self` |
| `getTerm` | — | `string` |
| `setType` | `QuerySearchTypeEnum\|array<int, QuerySearchTypeEnum>` `$type` | `self` |
| `getType` | — | `QuerySearchTypeEnum\|array<int, QuerySearchTypeEnum>` |
| `isWildcard` | — | `bool` |
