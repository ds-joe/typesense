# Connection

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Data\Connection\Connection</span>
  <span class="doc-kind-pill">Connection Manager</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="getting-started.md">Getting Started</a> guide.</p>
</div>

Manages the lifecycle of a lazily initialized `Typesense\Client` instance. No client is instantiated until `connect()` or `reconnect()` is called.

## `__construct`

Stores the initial `ConnectionConfig` without creating the underlying HTTP client.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$config` | `ConnectionConfig` | *required* | Validated connection configuration |

## `getConfig`

Returns the active `ConnectionConfig` used to build the client.

| Parameter | Type | Default | Description |
|---|---|---|---|
| *(none)* | — | — | — |

**Expected output:**

## `setConfig`

Replaces the active configuration. If a **different object instance** (`$this->config !== $config`) is passed, the cached `Typesense\Client` is invalidated so the next `connect()` builds a fresh client. Passing the exact same instance is a no-op.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$config` | `ConnectionConfig` | *required* | New configuration instance |

**Expected output:**

## `getClient`

Returns the cached `Typesense\Client` instance **without** initializing a new one (`null` if not yet connected or after `setConfig()` invalidated it).

| Parameter | Type | Default | Description |
|---|---|---|---|
| *(none)* | — | — | — |

**Expected output:**

## `connect`

Returns the cached `Typesense\Client`, instantiating it lazily on first access with `$this->config->toClientConfig()`. Subsequent calls reuse the same client until invalidated by `setConfig()` or replaced by `reconnect()`.

| Parameter | Type | Default | Description |
|---|---|---|---|
| *(none)* | — | — | — |

## `reconnect`

Replaces the cached `Typesense\Client` with a freshly instantiated one. If `$config` is passed, it also becomes the active configuration. Both properties are swapped **only after** instantiation succeeds, so a failure leaves previous state intact.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$config` | `?ConnectionConfig` | `null` | Optional replacement config; reuses current config when `null` |

**Expected output:**

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `ConnectionConfig` `$config` | `void` |
| `getConfig` | — | `ConnectionConfig` |
| `setConfig` | `ConnectionConfig` `$config` | `self` |
| `getClient` | — | `Typesense\Client\|null` |
| `connect` | — | `Typesense\Client` |
| `reconnect` | `?ConnectionConfig` `$config = null` | `self` |
