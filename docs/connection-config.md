# ConnectionConfig

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Data\Connection\ConnectionConfig</span>
  <span class="doc-kind-pill">final readonly DTO</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="getting-started.md">Getting Started</a> guide.</p>
</div>

Immutable, validated Typesense client configuration built via `ConnectionConfig::fromArray()`. Its constructor is `private`, guaranteeing every instance is validated before use.

## Public Readonly Properties

| Property | Type | Default (in `fromArray`) | Description |
|---|---|---|---|
| `$apiKey` | `string` | *required* | Non-empty API key |
| `$nodes` | `list<NodeConfig>` | *required* | Normalized node list (`host`, `port`, `path`, `protocol`) |
| `$nearestNode` | `?NodeConfig` | `null` | Optional single nearest node definition |
| `$connectionTimeoutSeconds` | `int` | `2` | Retained for compatibility; omitted by `toClientConfig()` |
| `$healthcheckIntervalSeconds` | `int` | `30` | Seconds between node healthchecks (`>= 1`) |
| `$numRetries` | `int` | `3` | Retry count on transient failures (`>= 0`) |
| `$retryIntervalSeconds` | `float` | `1.0` | Seconds between retries (finite `>= 0`) |
| `$logger` | `?Psr\Log\LoggerInterface` | `null` | Optional custom PSR-3 logger |
| `$logLevel` | `?int` | `null` | Optional log level (cannot be set alongside `$logger`) |

## `fromArray`

Validates and normalizes a raw associative array into an immutable `ConnectionConfig`.

Throws `\InvalidArgumentException` if any key is missing, out of range, has unknown node keys, invalid protocol (only `http`/`https`), invalid host/port (`1`–`65535`), invalid path, or if both `logger` and `log_level` are set.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$config` | `array<string, mixed>` | *required* | Raw connection settings array |

## `toClientConfig`

Returns the configuration array expected by `typesense/typesense-php` `6.1`. Intentionally **omits** `connection_timeout_seconds` (not supported by `typesense-php` `6.1`) and omits `nearest_node`, `logger`, and `log_level` when unset.

| Parameter | Type | Default | Description |
|---|---|---|---|
| *(none)* | — | — | — |

**Expected output:**

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `fromArray` *(static)* | `array<string, mixed>` `$config` | `self` |
| `toClientConfig` | — | `array<string, mixed>` |
