# Validation & Transformation

`yb/typesense` strictly separates **state**, **validation**, **transformation**, and **network calls**.

## Layer Separation Diagram

<figure class="doc-diagram">
  <svg viewBox="0 0 760 185" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Separation of DTOs, Validators, Transformers, and Repositories">
    <rect x="16" y="34" width="166" height="106" rx="10" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.5"/>
    <text x="99" y="64" text-anchor="middle" font-size="13.5" font-weight="700" fill="var(--diagram-text)">DTOs &amp; Enums</text>
    <text x="99" y="86" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">src/Data/ · src/Enums/</text>
    <text x="99" y="106" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">Hold typed state only</text>
    <text x="99" y="122" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">No HTTP calls</text>
    <rect x="202" y="34" width="168" height="106" rx="10" fill="var(--diagram-node-accent)" stroke="var(--diagram-border-accent)" stroke-width="1.5"/>
    <text x="286" y="64" text-anchor="middle" font-size="13.5" font-weight="700" fill="var(--diagram-text)">Validators</text>
    <text x="286" y="86" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">src/Validators/</text>
    <text x="286" y="106" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">Assert only → void</text>
    <text x="286" y="122" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">Throw domain exceptions</text>
    <rect x="390" y="34" width="170" height="106" rx="10" fill="var(--diagram-node-alt)" stroke="var(--diagram-border-blue)" stroke-width="1.5"/>
    <text x="475" y="64" text-anchor="middle" font-size="13.5" font-weight="700" fill="var(--diagram-text)">Transformers</text>
    <text x="475" y="86" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">src/Transformers/</text>
    <text x="475" y="106" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">DTOs → Typesense arrays</text>
    <text x="475" y="122" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">Re-validate before emit</text>
    <rect x="580" y="34" width="164" height="106" rx="10" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.5"/>
    <text x="662" y="64" text-anchor="middle" font-size="13.5" font-weight="700" fill="var(--diagram-text)">Repositories</text>
    <text x="662" y="86" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">src/Repositories/</text>
    <text x="662" y="106" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">Only layer calling</text>
    <text x="662" y="122" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">Typesense endpoints</text>
  </svg>
  <figcaption>Each layer has one strict responsibility across the entire package.</figcaption>
</figure>

## Validation Examples

```php
use Yb\Typesense\Data\Query\QueryPaginate;
use Yb\Typesense\Data\Schema\Field;
use Yb\Typesense\Enums\Schema\FieldTypeEnum;
use Yb\Typesense\Validators\TypesenseQueryValidator;
use Yb\Typesense\Validators\TypesenseSchemaValidator;

# Query validator assertions (return void or throw QueryProcessingException)
TypesenseQueryValidator::validatePagination(new QueryPaginate(perPage: 25, page: 1));
TypesenseQueryValidator::validateFilterField('$countries.code');

# Schema validator assertions (return void or throw \InvalidArgumentException)
$fields = [new Field('created_at', FieldTypeEnum::INT64, optional: false, index: true)];
TypesenseSchemaValidator::validateFields($fields);
TypesenseSchemaValidator::validateDefaultSortingField($fields, 'created_at');
TypesenseSchemaValidator::validateListPagination(offset: 0, limit: 25);
```

## Transformation Examples

```php
use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Data\Query\QueryInclude;
use Yb\Typesense\Data\Query\QuerySearch;
use Yb\Typesense\Data\Query\QuerySort;
use Yb\Typesense\Enums\Query\QueryIncludeStrategyEnum;
use Yb\Typesense\Enums\Query\QuerySearchTypeEnum;
use Yb\Typesense\Enums\Query\QuerySortTypeEnum;

$qt = $typesense->transformer()->query();

$qt->toSearchExpression(new QuerySearch('key', [QuerySearchTypeEnum::DEFAULT, QuerySearchTypeEnum::EXACT]));
# ['q' => 'key', 'prefix' => 'true,false']

$qt->toSortExpression([new QuerySort('price', QuerySortTypeEnum::ASC), new QuerySort('created_at', QuerySortTypeEnum::DESC)]);
# 'price:asc,created_at:desc'

$qt->toIncludeExpression([new QueryInclude('*'), new QueryInclude('$countries(name)', QueryIncludeStrategyEnum::MERGE)]);
# '*,$countries(name, strategy:merge)'

$qt->toMultiSearchParams([
    (new Query('products'))->search(new QuerySearch('desk'))->queryBy('title'),
    (new Query('articles'))->search(new QuerySearch('desk'))->queryBy('headline'),
]);
```

## Exceptions & Error Handling

| Exception | Extends | HTTP Code | When Thrown |
|---|---|---|---|
| `QueryProcessingException` | `InvalidArgumentException` | — | Invalid query builder or parameter values |
| `TypesenseCollectionAlreadyExistsException` | `Typesense\Exceptions\ObjectAlreadyExists` | `409` | Creating or cloning to an existing collection name |
| `TypesenseCollectionNotFoundException` | `Typesense\Exceptions\ObjectNotFound` | `404` | Accessing, updating, cloning, or deleting a missing collection |
| `TypesenseDocumentNotFoundException` | `Typesense\Exceptions\ObjectNotFound` | `404` | `findOrFail()` on a missing document ID |

```php
use Yb\Typesense\Exceptions\Document\TypesenseDocumentNotFoundException;
use Yb\Typesense\Exceptions\Query\QueryProcessingException;
use Yb\Typesense\Exceptions\Schema\TypesenseCollectionAlreadyExistsException;
use Yb\Typesense\Exceptions\Schema\TypesenseCollectionNotFoundException;

try {
    $doc = $typesense->repository()->document()->findOrFail('products', '9999');
} catch (TypesenseCollectionNotFoundException $e) {
    $missingCollection = $e->getCollectionName(); # 404
} catch (TypesenseDocumentNotFoundException $e) {
    $missingId = $e->getDocumentId();             # 404
} catch (TypesenseCollectionAlreadyExistsException $e) {
    $existing = $e->getCollectionName();          # 409
} catch (QueryProcessingException $e) {
    $reason = $e->getMessage();
}
```

## Related Classes

- `TypesenseValidator` · `TypesenseQueryValidator` · `TypesenseSchemaValidator`
- `TypesenseTransformer` · `TypesenseQueryTransformer`
- `QueryProcessingException` · `TypesenseCollectionAlreadyExistsException` · `TypesenseCollectionNotFoundException` · `TypesenseDocumentNotFoundException`
