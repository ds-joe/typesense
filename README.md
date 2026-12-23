# A Typesense PHP client

[![Latest Version on Packagist](https://img.shields.io/packagist/v/yb/typesense.svg?style=flat-square)](https://packagist.org/packages/yb/typesense)
[![Tests](https://github.com/yb/typesense/actions/workflows/run-tests.yml/badge.svg)](https://github.com/yb/typesense/actions/workflows/run-tests.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/yb/typesense.svg?style=flat-square)](https://packagist.org/packages/yb/typesense)

A Typesense PHP client for interacting with Typesense search engine.

## Support us

[<img src="https://spatie.be/github-ad-image/typesense.jpg" width="419px" />](https://spatie.be/github-ad-click/typesense)

We invest a lot of resources into creating [best in class open source packages](https://spatie.be/open-source). You can support us by [buying one of our paid products](https://spatie.be/open-source/support-us).

We highly appreciate you sending us a postcard from your hometown, mentioning which of our package(s) you are using. You'll find our address on [our contact page](https://spatie.be/about-us). We publish all received postcards on [our virtual postcard wall](https://spatie.be/open-source/postcards).

## Installation

You can install the package via composer:

```bash
composer require yb/typesense
```

## Usage

Connection settings are plain arrays. `ConnectionConfig` validates and normalizes them into the shape expected by the Typesense client:

```php
use Typesense\Client as TypesenseClient;
use Yb\Typesense\Data\Connection\ConnectionConfig;

$config = ConnectionConfig::fromArray([
    'api_key' => 'xyz',
    'nodes' => [
        [
            'host' => 'localhost',
            'port' => '8108',
            'path' => '',
            'protocol' => 'http',
        ],
    ],
    'healthcheck_interval_seconds' => 30,
    'num_retries' => 3,
    'retry_interval_seconds' => 1,
]);

$client = new TypesenseClient($config->toClientConfig());
```

Or load the settings from a config file:

```php
$config = ConnectionConfig::fromArray(require __DIR__ . '/config/typesense.php');
```

An example config lives in [`config/typesense.example.php`](config/typesense.example.php) (copy it to `config/typesense.php`, which is git-ignored), and [`index.php`](index.php) shows the full connection flow.

`nearest_node` is optional and only useful when connecting to a multi-node (Raft) cluster. `connection_timeout_seconds` is accepted for compatibility, but typesense-php 6.1 does not support it.

### Building a search query

`Query` builds Typesense search parameters fluently, and `TypesenseQueryTransformer` renders them into the flat array the search endpoint expects:

```php
use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Data\Query\QueryFilter;
use Yb\Typesense\Data\Query\QueryInclude;
use Yb\Typesense\Data\Query\QueryPaginate;
use Yb\Typesense\Data\Query\QuerySearch;
use Yb\Typesense\Data\Query\QuerySort;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;
use Yb\Typesense\Enums\Query\QuerySortTypeEnum;
use Yb\Typesense\Transformers\TypesenseQueryTransformer;

$query = (new Query('users'))
    ->search(new QuerySearch('john'))
    ->queryBy(['username', 'email'])
    ->filterBy('status', new QueryFilter('status', 'active', QueryFilterTypeEnum::EXACT))
    ->sortBy('created_at', new QuerySort('created_at', QuerySortTypeEnum::DESC))
    ->paginate(new QueryPaginate(15));

$params = (new TypesenseQueryTransformer())->toSearchParams($query);
```

The document repository runs it for you, and keeps a raw escape hatch:

```php
$results = $typesense->repository()->document()->search($query);
$raw = $typesense->repository()->document()->searchRaw('users', ['q' => 'john', 'query_by' => 'username']);
```

### Filtering documents with `QueryFilter`

`QueryFilter` describes one `filter_by` fragment (field, value, type and logical condition), and `TypesenseQueryTransformer::toFilterExpression()` renders one filter or a list of them into a Typesense expression:

```php
use Yb\Typesense\Data\Query\QueryFilter;
use Yb\Typesense\Enums\Query\QueryFilterConditionEnum;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;

$expression = (new TypesenseQueryTransformer())->toFilterExpression([
    new QueryFilter('status', 'active', QueryFilterTypeEnum::EXACT),
    new QueryFilter('age', [18, 30], QueryFilterTypeEnum::RANGE, QueryFilterConditionEnum::AND),
    new QueryFilter('role', ['admin', 'editor'], QueryFilterTypeEnum::IN, QueryFilterConditionEnum::OR),
]);
// status:=active && age:[18..30] || role:[admin,editor]
```

`deleteBy()`, `updateBy()`, `all()` and `export()` accept a raw string, a single `QueryFilter` or a list of filters. `DocumentExportParameter` itself only carries the compiled expression string:

```php
$repository = $typesense->repository()->document();

// Delete by a raw expression (unchanged).
$repository->deleteBy('users', 'id:=2');

// Delete with a filter object.
$repository->deleteBy('users', new QueryFilter('id', '2', QueryFilterTypeEnum::EXACT));

// Update every document matching a filter list.
$repository->updateBy('users', ['status' => 'archived'], [
    new QueryFilter('status', 'inactive', QueryFilterTypeEnum::EXACT),
    new QueryFilter('created_at', [0, time()], QueryFilterTypeEnum::RANGE),
]);

// Export with filter objects, or hand the export a compiled parameter.
$repository->export('users', new QueryFilter('id', '1', QueryFilterTypeEnum::EXACT));
$parameter = new DocumentExportParameter(filterBy: 'id:=1');
```

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](https://github.com/spatie/.github/blob/main/CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [Youssef Bibawy](https://github.com/yb)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
