# Validation and transformation

Two stages turn the typed objects into something Typesense understands:

1. **Validation** asserts that each stored value has the right shape and range.
2. **Transformation** renders validated values into Typesense's flat parameter strings.

Both are exposed through the master `TypesenseTransformer` and `TypesenseValidator`, and both are also reachable from the repository layer.

---

# `Yb\Typesense\Transformers\TypesenseTransformer`

Master transformer; lazily composes the query transformer.

```php
public function __construct(?TypesenseQueryTransformer $query = null)
```

| Method | Signature | Description |
|---|---|---|
| `setQuery` | `setQuery(TypesenseQueryTransformer $query): self` | Inject the query transformer. |
| `query` | `query(): TypesenseQueryTransformer` | Get or lazily create it. |

```php
$params = $typesense->transformer()->query()->toSearchParams($query);
```

---

# `Yb\Typesense\Transformers\TypesenseQueryTransformer`

All methods throw `Yb\Typesense\Exceptions\Query\QueryProcessingException` for unrenderable input.

| Method | Signature | Description |
|---|---|---|
| `toSearchParams` | `toSearchParams(Query $query): array` | Render the whole parameter bag. Defaults `q` to `*`; validates every stored parameter first. |
| `toMultiSearchParams` | `toMultiSearchParams(array $queries): array` | `array<int, Query>` → one payload per query with its `collection`; validates the list and each query. |
| `toSearchExpression` | `toSearchExpression(QuerySearch $search): array` | `q` + `prefix` (`true`/`false`, or `true,false,...` per field). Wildcard terms emit no `prefix`. |
| `toFilterExpression` | `toFilterExpression(string\|QueryFilter\|array $filter): string` | Compile filters; `AND` groups are parenthesized when combined with `OR`. Raw strings are validated and trimmed. |
| `toSortExpression` | `toSortExpression(array $sorts): string` | `field:asc,other:desc`. |
| `toIncludeExpression` | `toIncludeExpression(array $includes): string` | `field,$join(name, strategy:merge)`. |

```php
$transformer = $typesense->transformer()->query();

$transformer->toSearchParams($query);
// ['q' => 'john', 'prefix' => true, 'query_by' => 'title,body', 'filter_by' => 'status:=active']

$transformer->toFilterExpression([
  new QueryFilter('status', 'active', QueryFilterTypeEnum::EXACT),
  new QueryFilter('role', ['admin'], QueryFilterTypeEnum::IN, QueryFilterConditionEnum::OR),
]);
// "status:=active || role:[admin]"

$transformer->toMultiSearchParams([
  (new Query('users'))->search(new QuerySearch('john'))->queryBy('username'),
]);
// [['collection' => 'users', 'q' => 'john', 'prefix' => true, 'query_by' => 'username']]
```

---

# `Yb\Typesense\Validators\TypesenseQueryValidator`

Static assertions for query values. Every method is `public static`, returns `void`, and throws `QueryProcessingException` on failure.

| Method | Signature | Validates |
|---|---|---|
| `validateSearch` | `validateSearch(mixed $search): void` | A `QuerySearch` instance. |
| `validateSearchTypes` | `validateSearchTypes(mixed $type): void` | A `QuerySearchTypeEnum` or non-empty list of them. |
| `validateQueryBy` | `validateQueryBy(mixed $fields): void` | Non-empty list of non-empty strings. |
| `validateQueryByRequired` | `validateQueryByRequired(string $query, ?string $queryBy): void` | A non-wildcard term has `query_by`. |
| `validateFilters` | `validateFilters(mixed $filters): void` | Non-empty list of `QueryFilter`, each with a valid field name. |
| `validateFilterField` | `validateFilterField(mixed $field): void` | Field matches `[A-Za-z0-9_.$-]+`. |
| `validateQueries` | `validateQueries(mixed $queries): void` | Non-empty list of `Query` instances. |
| `validateFilterValue` | `validateFilterValue(QueryFilter $filter): void` | The value fits the filter type. |
| `validateScalarOrList` | `validateScalarOrList(mixed $value): void` | Scalar or non-empty list of scalars. |
| `validateList` | `validateList(mixed $value): void` | Non-empty array of scalars. |
| `validateRange` | `validateRange(mixed $value): void` | Exactly two scalars. |
| `validateComparable` | `validateComparable(mixed $value): void` | Int, float or numeric string. |
| `validateQueryByWeights` | `validateQueryByWeights(mixed $weights, ?array $queryBy): void` | Integers/digit strings 0–127, count matches `query_by`. |
| `validateFieldList` | `validateFieldList(mixed $fields, string $label): void` | Non-empty list of non-empty strings. |
| `validateNonNegativeInt` | `validateNonNegativeInt(mixed $value, string $label): void` | Integer `>= 0`. |
| `validatePositiveInt` | `validatePositiveInt(mixed $value, string $label): void` | Integer `>= 1`. |
| `validateNonEmptyString` | `validateNonEmptyString(mixed $value, string $label): void` | Non-blank string. |
| `validateBool` | `validateBool(mixed $value, string $label): void` | Boolean. |
| `validateSorts` | `validateSorts(mixed $sorts): void` | Non-empty list of `QuerySort`, at most 3. |
| `validateIncludes` | `validateIncludes(mixed $includes): void` | Non-empty list of `QueryInclude`. |
| `validatePagination` | `validatePagination(mixed $paginate): void` | `QueryPaginate` with `per_page` 1–250 and `page >= 1`. |
| `validateBatchSize` | `validateBatchSize(int $batchSize): void` | `>= 1`. |
| `validateFilterExpression` | `validateFilterExpression(?string $filterBy): void` | `null` or a non-blank expression. |
| `validateFieldNames` | `validateFieldNames(array $fields): void` | Every entry is a non-empty string. |

```php
use Yb\Typesense\Validators\TypesenseQueryValidator;

TypesenseQueryValidator::validatePositiveInt(10, 'limit'); // ok
TypesenseQueryValidator::validatePositiveInt(0, 'limit');  // throws QueryProcessingException
```

---

# `Yb\Typesense\Validators\TypesenseSchemaValidator`

Static assertions for collection schemas. Throws `InvalidArgumentException`.

| Method | Signature | Validates |
|---|---|---|
| `validateFields` | `validateFields(array $fields): void` | Every entry is a `Field`. |
| `validateListPagination` | `validateListPagination(int $offset, ?int $limit): void` | `offset >= 0` and `limit` null or `>= 0`. |
| `validateDefaultSortingField` | `validateDefaultSortingField(array $fields, string $name): void` | Field is declared, numeric, non-optional and indexed. |

```php
TypesenseSchemaValidator::validateDefaultSortingField($collection->getFields(), 'created_at');
```

---

# `Yb\Typesense\Validators\TypesenseValidator`

Master validator registering the query and schema validators.

```php
public function __construct(
  ?TypesenseQueryValidator $query = null,
  ?TypesenseSchemaValidator $schema = null
)
```

| Method | Signature | Description |
|---|---|---|
| `setQuery` | `setQuery(TypesenseQueryValidator $query): self` | Inject the query validator. |
| `query` | `query(): TypesenseQueryValidator` | Get or lazily create it. |
| `setSchema` | `setSchema(TypesenseSchemaValidator $schema): self` | Inject the schema validator. |
| `schema` | `schema(): TypesenseSchemaValidator` | Get or lazily create it. |

```php
$typesense->validator()->query()::validateSearch($search);
$typesense->validator()->schema()::validateFields($fields);
```

---

# `Yb\Typesense\Exceptions\Query\QueryProcessingException`

```php
namespace Yb\Typesense\Exceptions\Query;

class QueryProcessingException extends \InvalidArgumentException
```

Thrown by the query validator, the query transformer and the query/import parameter objects. Extends `InvalidArgumentException`, so existing `catch (InvalidArgumentException)` blocks keep working.

```php
try {
  (new Query('users'))->limit(-1);
} catch (QueryProcessingException $exception) {
  $exception->getMessage(); // "`limit` must be an integer >= 0."
}
```

Next: [Enums and reference](enums-and-reference.md)
