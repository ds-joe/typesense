# Getting Started

This guide covers requirements, installation, configuring a validated connection, bootstrapping the facade, and running your first collection and search calls.

## Requirements

- **PHP** `^8.4`
- **`symfony/http-client`** `^8.2`
- **`typesense/typesense-php`** `^6.1`
- A running Typesense server (default local port `8108`)

## Installation

```bash
composer require yb/typesense
```

## Configuration

Connection settings are passed as a plain associative array to `ConnectionConfig::fromArray()`. The package ships no config files.

```php
use Yb\Typesense\Data\Connection\ConnectionConfig;

$config = ConnectionConfig::fromArray([
    'api_key' => 'YOUR_API_KEY',
    'nodes' => [
        [
            'host' => 'localhost',
            'port' => '8108',
            'path' => '',
            'protocol' => 'http',
        ],
    ],
    'nearest_node' => ['host' => 'localhost', 'port' => '8108'],
    'connection_timeout_seconds' => 2,
    'healthcheck_interval_seconds' => 30,
    'num_retries' => 5,
    'retry_interval_seconds' => 0.5,
]);
```

Inspect the normalized client config passed to `typesense/typesense-php` `6.1` (note `connection_timeout_seconds` is intentionally omitted):

```php
$clientConfig = $config->toClientConfig();
```

**Expected output:**

```php
[
    'api_key' => 'YOUR_API_KEY',
    'nodes' => [
        ['host' => 'localhost', 'port' => '8108', 'path' => '', 'protocol' => 'http'],
    ],
    'num_retries' => 5,
    'retry_interval_seconds' => 0.5,
    'healthcheck_interval_seconds' => 30,
    'nearest_node' => ['host' => 'localhost', 'port' => '8108', 'path' => '', 'protocol' => 'http'],
]
```

## Managing the Connection Lifecycle

`Connection` defers creating `Typesense\Client` until `connect()` or `reconnect()` is called.

```php
use Yb\Typesense\Data\Connection\Connection;
use Yb\Typesense\Data\Connection\ConnectionConfig;

$connection = new Connection($config);

$before = $connection->getClient(); # null — no client yet
$client = $connection->connect();   # initializes and caches Typesense\Client
$health = $client->health->retrieve();

# Swapping to a new config instance invalidates the cached client
$newConfig = ConnectionConfig::fromArray([
    'api_key' => 'YOUR_NEW_API_KEY',
    'nodes' => [['host' => 'localhost', 'port' => '8109']],
]);
$connection->setConfig($newConfig); # getClient() is null again

# Or atomically swap config + instantiate a fresh client immediately
$connection->reconnect($newConfig);
```

**Expected output** *(representative Typesense server response for `$health`)*:

```php
# Representative Typesense server response
[
    'ok' => true,
]
```

## Bootstrapping the Facade

Wrap `Connection` in `Typesense`. The facade lazily creates `TypesenseValidator`, `TypesenseTransformer`, and `TypesenseRepository` on first access.

<figure class="doc-diagram">
  <svg viewBox="0 0 740 165" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Typesense facade lazy delegation diagram">
    <defs>
      <marker id="arr-gs" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
        <path d="M 0 0 L 10 5 L 0 10 z" fill="var(--diagram-line)"/>
      </marker>
    </defs>
    <rect x="20" y="52" width="150" height="60" rx="10" fill="var(--diagram-node-accent)" stroke="var(--diagram-border-accent)" stroke-width="1.8"/>
    <text x="95" y="79" text-anchor="middle" font-size="14" font-weight="700" fill="var(--diagram-text)">Typesense</text>
    <text x="95" y="98" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">Facade</text>
    <line x1="170" y1="68" x2="250" y2="28" stroke="var(--diagram-line)" stroke-width="1.4" marker-end="url(#arr-gs)"/>
    <line x1="170" y1="78" x2="250" y2="66" stroke="var(--diagram-line)" stroke-width="1.4" marker-end="url(#arr-gs)"/>
    <line x1="170" y1="88" x2="250" y2="104" stroke="var(--diagram-line)" stroke-width="1.4" marker-end="url(#arr-gs)"/>
    <line x1="170" y1="98" x2="250" y2="142" stroke="var(--diagram-line)" stroke-width="1.4" marker-end="url(#arr-gs)"/>
    <rect x="256" y="10" width="215" height="32" rx="7" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.3"/>
    <text x="363" y="30" text-anchor="middle" font-size="12" font-family="var(--font-mono)" fill="var(--diagram-text)">connection() → Connection</text>
    <rect x="256" y="48" width="215" height="32" rx="7" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.3"/>
    <text x="363" y="68" text-anchor="middle" font-size="12" font-family="var(--font-mono)" fill="var(--diagram-text)">validator() → TypesenseValidator</text>
    <rect x="256" y="86" width="215" height="32" rx="7" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.3"/>
    <text x="363" y="106" text-anchor="middle" font-size="12" font-family="var(--font-mono)" fill="var(--diagram-text)">transformer() → TypesenseTransformer</text>
    <rect x="256" y="124" width="215" height="32" rx="7" fill="var(--diagram-node-alt)" stroke="var(--diagram-border-blue)" stroke-width="1.3"/>
    <text x="363" y="144" text-anchor="middle" font-size="12" font-family="var(--font-mono)" fill="var(--diagram-text)">repository() → TypesenseRepository</text>
    <text x="500" y="68" font-size="11.5" fill="var(--diagram-muted)">← lazy instantiated on first call</text>
    <text x="500" y="106" font-size="11.5" fill="var(--diagram-muted)">← lazy instantiated on first call</text>
    <text x="500" y="144" font-size="11.5" fill="var(--diagram-muted)">← receives $this-&gt;connection</text>
  </svg>
  <figcaption>Lazy wiring inside the <code>Typesense</code> facade.</figcaption>
</figure>

```php
use Yb\Typesense\Data\Connection\Connection;
use Yb\Typesense\Data\Connection\ConnectionConfig;
use Yb\Typesense\Typesense;

$typesense = new Typesense(
    new Connection(ConnectionConfig::fromArray([
        'api_key' => 'YOUR_API_KEY',
        'nodes' => [['host' => 'localhost', 'port' => '8108']],
    ]))
);

# No HTTP request runs until a repository method calls connect().
$collections = $typesense->repository()->collection()->list();
```

**Expected output** *(representative Typesense server response)*:

```php
# Representative Typesense server response
[
    [
        'name' => 'products',
        'num_documents' => 1240,
        'fields' => [
            ['name' => 'title', 'type' => 'string', 'facet' => false, 'index' => true, 'optional' => false],
            ['name' => 'price', 'type' => 'float', 'facet' => true, 'index' => true, 'optional' => false],
        ],
        'default_sorting_field' => 'price',
        'enable_nested_fields' => false,
    ],
]
```

## Quick End-to-End Example

```php
use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Data\Query\QueryFilter;
use Yb\Typesense\Data\Query\QueryPaginate;
use Yb\Typesense\Data\Query\QuerySearch;
use Yb\Typesense\Data\Query\QuerySort;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;
use Yb\Typesense\Enums\Query\QuerySortTypeEnum;

$query = (new Query('products'))
    ->search(new QuerySearch('mechanical keyboard'))
    ->queryBy(['title', 'description'])
    ->filterBy(new QueryFilter('price', [50, 200], QueryFilterTypeEnum::RANGE))
    ->sortBy(new QuerySort('price', QuerySortTypeEnum::ASC))
    ->paginate(new QueryPaginate(perPage: 10, page: 1));

$result = $typesense->repository()->document()->search($query);
```

## Related Classes

- `Typesense` · `Connection` · `ConnectionConfig` · `TypesenseRepository`
