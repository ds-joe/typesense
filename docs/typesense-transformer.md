# TypesenseTransformer

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Transformers\TypesenseTransformer</span>
  <span class="doc-kind-pill">Transformer Aggregator</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="validation-and-transformation.md">Validation & Transformation</a> guide.</p>
</div>

Master transformer exposing `TypesenseQueryTransformer` via lazy instantiation.

## `__construct`

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$query` | `?TypesenseQueryTransformer` | `null` | Optional query transformer override |

## `query` & `setQuery`

`query()` lazily creates and returns `TypesenseQueryTransformer`. `setQuery()` swaps it and returns `$this`.

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `?TypesenseQueryTransformer` `$query = null` | `void` |
| `setQuery` | `TypesenseQueryTransformer` `$query` | `self` |
| `query` | — | `TypesenseQueryTransformer` |
