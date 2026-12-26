# QueryParameter

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Data\Query\QueryParameter</span>
  <span class="doc-kind-pill">Parameter Bag</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="queries.md">Queries</a> guide.</p>
</div>

Stores query parameters keyed by `QueryParameterEnum`. Used internally by `Query` and externally for passing common parameters to `TypesenseDocumentRepository::multiSearch()`.

## `set`, `get`, `has`, `remove`

Passing `null` to `set()` automatically removes the key.

## `merge` & `reset`

`merge()` accepts another `QueryParameter` or an associative array whose string keys match `QueryParameterEnum` values (`QueryParameterEnum::from()`). `reset()` clears all stored parameters.

## `toArray` vs `toRawArray`

- `toArray()` returns parameters **exactly as stored** (no default `q` injected) — ideal for `multiSearch()` common URL params.
- `toRawArray()` injects `'q' => '*'` when omitted and filters out `null` values, leaving DTO objects (`QuerySearch`, `QueryFilter`, etc.) unrendered. Do **not** send `toRawArray()` directly to Typesense; use `TypesenseQueryTransformer::toSearchParams()`.

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `set` | `QueryParameterEnum` `$key`, `mixed` `$value` | `self` |
| `get` | `QueryParameterEnum` `$key`, `mixed` `$default = null` | `mixed` |
| `has` | `QueryParameterEnum` `$key` | `bool` |
| `remove` | `QueryParameterEnum` `$key` | `self` |
| `merge` | `self\|array<string, mixed>` `$parameters` | `self` |
| `reset` | — | `self` |
| `toArray` | — | `array<string, mixed>` |
| `toRawArray` | — | `array<string, mixed>` |
