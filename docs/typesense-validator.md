# TypesenseValidator

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Validators\TypesenseValidator</span>
  <span class="doc-kind-pill">Validator Aggregator</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="validation-and-transformation.md">Validation & Transformation</a> guide.</p>
</div>

Master validator lazily exposing `TypesenseQueryValidator` and `TypesenseSchemaValidator`.

## `__construct`

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$query` | `?TypesenseQueryValidator` | `null` | Optional query validator override |
| `$schema` | `?TypesenseSchemaValidator` | `null` | Optional schema validator override |

## `query`, `setQuery`, `schema`, `setSchema`

`query()` and `schema()` lazily construct their respective validators on first access. `setQuery()` and `setSchema()` replace them and return `$this`.

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `?TypesenseQueryValidator` `$query = null`, `?TypesenseSchemaValidator` `$schema = null` | `void` |
| `setQuery` | `TypesenseQueryValidator` `$query` | `self` |
| `query` | — | `TypesenseQueryValidator` |
| `setSchema` | `TypesenseSchemaValidator` `$schema` | `self` |
| `schema` | — | `TypesenseSchemaValidator` |
