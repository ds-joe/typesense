# Typesense

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Typesense</span>
  <span class="doc-kind-pill">Facade Class</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="getting-started.md">Getting Started</a> guide.</p>
</div>

Top-level entry point for the `yb/typesense` package. Holds a `Connection` and lazily creates the `TypesenseValidator`, `TypesenseTransformer`, and `TypesenseRepository` instances on first access.

## `__construct`

Creates the facade with a required `Connection` and optional custom validator, transformer, or repository overrides (useful for dependency injection or unit testing).

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$connection` | `Connection` | *required* | Active connection manager |
| `$validator` | `?TypesenseValidator` | `null` | Optional custom validator instance |
| `$transformer` | `?TypesenseTransformer` | `null` | Optional custom transformer instance |
| `$repository` | `?TypesenseRepository` | `null` | Optional custom repository instance |

## `connection`

Returns the active `Connection` instance. *(Canonical documentation for `connection(): Connection` shared by `TypesenseRepository` and `TypesenseCollectionRepository`.)*

Use this when you need to inspect the active config, call `connect()`, or trigger `reconnect()` on the underlying Typesense client.

| Parameter | Type | Default | Description |
|---|---|---|---|
| *(none)* | — | — | — |

## `setConnection`

Replaces the `Connection` instance on this object and returns `$this` for chaining. *(Canonical documentation for `setConnection(Connection): self` shared with `TypesenseRepository`.)*

Use this when switching between Typesense clusters or tenant connections at runtime.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$connection` | `Connection` | *required* | Replacement connection manager |

**Expected output:**

## `validator`

Returns the `TypesenseValidator` instance, lazily constructing a default one on first access.

| Parameter | Type | Default | Description |
|---|---|---|---|
| *(none)* | — | — | — |

**Expected output:**

## `setValidator`

Replaces the cached `TypesenseValidator` instance and returns `$this`.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$validator` | `TypesenseValidator` | *required* | Custom validator instance |

**Expected output:**

## `transformer`

Returns the `TypesenseTransformer` instance, lazily constructing one on first access. *(Canonical documentation for `transformer(): TypesenseTransformer` shared with `TypesenseDocumentRepository`.)*

Use this to preview or inspect the exact flat Typesense parameter array compiled from a `Query` before sending it over HTTP.

| Parameter | Type | Default | Description |
|---|---|---|---|
| *(none)* | — | — | — |

**Expected output:**

## `setTransformer`

Replaces the cached `TypesenseTransformer` instance and returns `$this`. *(Canonical documentation for `setTransformer(TypesenseTransformer): self` shared with `TypesenseDocumentRepository`.)*

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$transformer` | `TypesenseTransformer` | *required* | Custom transformer instance |

**Expected output:**

## `repository`

Returns the `TypesenseRepository` instance, lazily constructing it with `$this->connection` on first access.

| Parameter | Type | Default | Description |
|---|---|---|---|
| *(none)* | — | — | — |

## `setRepository`

Replaces the cached `TypesenseRepository` instance and returns `$this`.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$repository` | `TypesenseRepository` | *required* | Custom repository instance |

**Expected output:**

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `Connection` `$connection`, `?TypesenseValidator` `$validator = null`, `?TypesenseTransformer` `$transformer = null`, `?TypesenseRepository` `$repository = null` | `void` |
| `setConnection` | `Connection` `$connection` | `self` |
| `connection` | — | `Connection` |
| `setValidator` | `TypesenseValidator` `$validator` | `self` |
| `validator` | — | `TypesenseValidator` |
| `setTransformer` | `TypesenseTransformer` `$transformer` | `self` |
| `transformer` | — | `TypesenseTransformer` |
| `setRepository` | `TypesenseRepository` `$repository` | `self` |
| `repository` | — | `TypesenseRepository` |
