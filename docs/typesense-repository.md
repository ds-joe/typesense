# TypesenseRepository

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Repositories\TypesenseRepository</span>
  <span class="doc-kind-pill">Repository Aggregator</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="getting-started.md">Getting Started</a> guide.</p>
</div>

Master repository that holds the active `Connection` and lazily provides `TypesenseCollectionRepository` and `TypesenseDocumentRepository`.

## `__construct`

Creates the aggregator with a required `Connection` and optional pre-built collection and document repositories.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$connection` | `Connection` | *required* | Active connection manager |
| `$collection` | `?TypesenseCollectionRepository` | `null` | Optional collection repository |
| `$document` | `?TypesenseDocumentRepository` | `null` | Optional document repository |

## `connection` & `setConnection` *(Shared)*

<div class="shared-ref">
  <span class="shared-ref-badge">Shared Method</span>
  <span><code>connection():</code> <code>Connection</code> and <code>setConnection(Connection): self</code> follow the same contract documented on</span>
  <a href="typesense.md#connection">Typesense::connection()</a>
  <span>and</span>
  <a href="typesense.md#setconnection">Typesense::setConnection()</a>.
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="getting-started.md">Getting Started</a> guide.</p>
</div>

## `collection`

Returns the `TypesenseCollectionRepository`, lazily instantiating it with `$this->connection` on first access.

| Parameter | Type | Default | Description |
|---|---|---|---|
| *(none)* | — | — | — |

## `setCollection`

Replaces the cached `TypesenseCollectionRepository` instance and returns `$this`.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$collection` | `TypesenseCollectionRepository` | *required* | Replacement collection repository |

**Expected output:**

## `document`

Returns the `TypesenseDocumentRepository`, lazily instantiating it with `$this->collection()` on first access (so document calls share the collection repository's existence cache).

| Parameter | Type | Default | Description |
|---|---|---|---|
| *(none)* | — | — | — |

## `setDocument`

Replaces the cached `TypesenseDocumentRepository` instance and returns `$this`.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$document` | `TypesenseDocumentRepository` | *required* | Replacement document repository |

**Expected output:**

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `Connection` `$connection`, `?TypesenseCollectionRepository` `$collection = null`, `?TypesenseDocumentRepository` `$document = null` | `void` |
| `setConnection` *(shared)* | `Connection` `$connection` | `self` |
| `connection` *(shared)* | — | `Connection` |
| `setCollection` | `TypesenseCollectionRepository` `$collection` | `self` |
| `collection` | — | `TypesenseCollectionRepository` |
| `setDocument` | `TypesenseDocumentRepository` `$document` | `self` |
| `document` | — | `TypesenseDocumentRepository` |
