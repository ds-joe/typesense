# Getting started

## Requirements

Verified from `composer.json`:

| Requirement | Constraint |
|---|---|
| PHP | `^8.4` |
| `symfony/http-client` | `^8.2` |
| `typesense/typesense-php` | `^6.1` |
| `phpunit/phpunit` (dev) | `^11.0` |
| `friendsofphp/php-cs-fixer` (dev) | `^3.0` |

You also need a running Typesense server (any recent 30.x release) reachable over HTTP(S).

## Installation

```bash
composer require yb/typesense
```

## Configuration

Local connection settings live in `config/typesense.php`. The `config/` directory is **excluded from Git**, so nothing there is committed or shared. Copy the tracked example and fill in your own values:

```bash
cp config/typesense.example.php config/typesense.php
```

The structure (placeholder values only):

```php
<?php

return [
  'api_key' => 'YOUR_API_KEY',
  'nodes' => [
    [
      'host' => 'localhost',
      'port' => '8108',
      'path' => '',
      'protocol' => 'http',
    ],
  ],
  // Optional: the closest node in a multi-node cluster.
  'nearest_node' => [
    'host' => 'localhost',
    'port' => '8108',
    'path' => '',
    'protocol' => 'http',
  ],
  'connection_timeout_seconds' => 2,
  'healthcheck_interval_seconds' => 30,
  'num_retries' => 3,
  'retry_interval_seconds' => 1,
  // Optional PSR-3 logger; do not combine with log_level.
  'logger' => null,
  'log_level' => null,
];
```

## Bootstrapping

```php
use Yb\Typesense\Data\Connection\Connection;
use Yb\Typesense\Data\Connection\ConnectionConfig;
use Yb\Typesense\Typesense;

$config = require __DIR__ . '/config/typesense.php';

$typesense = new Typesense(
  new Connection(ConnectionConfig::fromArray($config))
);

// Lazy client (only created when first used):
$client = $typesense->connection()->connect();

// Repositories:
$collections = $typesense->repository()->collection();
$documents = $typesense->repository()->document();
```

---

# `Yb\Typesense\Typesense`

Composition root for the package. Holds one `Connection` and lazily creates the master validator, transformer and repository.

**Constructor**

```php
public function __construct(
  Connection $connection,
  ?TypesenseValidator $validator = null,
  ?TypesenseTransformer $transformer = null,
  ?TypesenseRepository $repository = null
)
```

Pass pre-built collaborators to override the lazy defaults.

| Method | Signature | Description |
|---|---|---|
| `setConnection` | `setConnection(Connection $connection): self` | Replace the connection. |
| `connection` | `connection(): Connection` | Get the connection. |
| `setValidator` | `setValidator(TypesenseValidator $validator): self` | Inject the master validator. |
| `validator` | `validator(): TypesenseValidator` | Get or lazily create the master validator. |
| `setTransformer` | `setTransformer(TypesenseTransformer $transformer): self` | Inject the master transformer. |
| `transformer` | `transformer(): TypesenseTransformer` | Get or lazily create the master transformer. |
| `setRepository` | `setRepository(TypesenseRepository $repository): self` | Inject the master repository. |
| `repository` | `repository(): TypesenseRepository` | Get or lazily create the master repository (shares the connection). |

```php
$typesense->setRepository($customRepository);
$typesense->repository(); // $customRepository
```

---

# `Yb\Typesense\Data\Connection\ConnectionConfig`

Immutable (`final readonly`) validated configuration for the Typesense client.

**Public properties**

| Property | Type |
|---|---|
| `apiKey` | `string` |
| `nodes` | `list<array{host: string, port: string, path: string, protocol: string}>` |
| `nearestNode` | `array{host: string, port: string, path: string, protocol: string}\|null` |
| `connectionTimeoutSeconds` | `int` |
| `healthcheckIntervalSeconds` | `int` |
| `numRetries` | `int` |
| `retryIntervalSeconds` | `float` |
| `logger` | `Psr\Log\LoggerInterface\|null` |
| `logLevel` | `int\|null` |

**`fromArray`**

```php
public static function fromArray(array $config): self
```

| Key | Type | Default | Rules |
|---|---|---|---|
| `api_key` | `string` | — | Required, non-empty after trimming |
| `nodes` | `array` | — | Required, non-empty list (or one node definition); each node may only contain `host`, `port`, `path`, `protocol` |
| `nearest_node` | `array` | `null` | Optional single node definition |
| `connection_timeout_seconds` | `int` | `2` | `>= 1` |
| `healthcheck_interval_seconds` | `int` | `30` | `>= 1` |
| `num_retries` | `int` | `3` | `>= 0` |
| `retry_interval_seconds` | `int\|float` | `1.0` | Finite, `>= 0` |
| `logger` | `LoggerInterface` | `null` | Must implement PSR-3 |
| `log_level` | `int` | `null` | Cannot be combined with `logger` |

Node defaults: `host` = `localhost`, `port` = `8108` (1–65535), `path` = ``, `protocol` = `http` (or `https`).

**Throws:** `InvalidArgumentException` for every rule above (exact messages are stable, e.g. `` `api_key` must be a non-empty string. ``).

```php
$config = ConnectionConfig::fromArray([
  'api_key' => 'YOUR_API_KEY',
  'nodes' => [['host' => 'localhost', 'port' => 8108]],
]);
$config->nodes[0]['protocol']; // "http"
```

**`toClientConfig`**

```php
public function toClientConfig(): array
```

Returns the array `typesense-php` expects: `api_key`, `nodes`, `num_retries`, `retry_interval_seconds`, `healthcheck_interval_seconds`, plus `nearest_node`, `logger` or `log_level` when set. `connection_timeout_seconds` is intentionally omitted because `typesense-php` 6.1 does not support it.

---

# `Yb\Typesense\Data\Connection\Connection`

Owns one lazily created `Typesense\Client` and its `ConnectionConfig`.

**Constructor**

```php
public function __construct(ConnectionConfig $config)
```

| Method | Signature | Description |
|---|---|---|
| `getConfig` | `getConfig(): ConnectionConfig` | Current configuration. |
| `setConfig` | `setConfig(ConnectionConfig $config): self` | Replace configuration; the cached client is discarded only when a different instance is assigned. |
| `getClient` | `getClient(): ?TypesenseClient` | Cached client without creating one. |
| `connect` | `connect(): TypesenseClient` | Return the cached client, creating it on first call. |
| `reconnect` | `reconnect(?ConnectionConfig $config = null): self` | Build a fresh client (optionally with new configuration); state is swapped only after construction succeeds. |

```php
$connection = new Connection($config);

$client = $connection->connect();  // Typesense\Client
$connection->getClient() === $client; // true

$connection->reconnect(); // new client, same config
```

---

# `Yb\Typesense\Repositories\TypesenseRepository`

Master repository that lazily composes the collection and document repositories over one `Connection`.

**Constructor**

```php
public function __construct(
  Connection $connection,
  ?TypesenseCollectionRepository $collection = null,
  ?TypesenseDocumentRepository $document = null
)
```

| Method | Signature | Description |
|---|---|---|
| `setConnection` | `setConnection(Connection $connection): self` | Replace the connection. |
| `connection` | `connection(): Connection` | Get the connection. |
| `setCollection` | `setCollection(TypesenseCollectionRepository $collection): self` | Inject the collection repository. |
| `collection` | `collection(): TypesenseCollectionRepository` | Get or lazily create it with the shared connection. |
| `setDocument` | `setDocument(TypesenseDocumentRepository $document): self` | Inject the document repository. |
| `document` | `document(): TypesenseDocumentRepository` | Get or lazily create it (wired with `collection()` and a transformer). |

```php
$repository = $typesense->repository();

$repository->collection()->list();
$repository->document()->find('users', '1');
```

Next: [Collections](collections.md) · [Documents](documents.md) · [Queries](queries.md)
