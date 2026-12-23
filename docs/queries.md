# Queries

The query layer builds Typesense search parameters fluently. Value objects record each option in a `QueryParameter` bag; [`TypesenseQueryTransformer`](validation-and-transformation.md) renders the bag into the flat array Typesense accepts.

```php
use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Data\Query\QueryFilter;
use Yb\Typesense\Data\Query\QuerySearch;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;

$query = (new Query('products'))
  ->search(new QuerySearch('mechanical keyboard'))
  ->queryBy(['title', 'description'])
  ->filterBy(new QueryFilter('in_stock', true, QueryFilterTypeEnum::EXACT))
  ->paginate(new QueryPaginate(15, 1));

$results = $typesense->repository()->document()->search($query);
```

Every fluent method returns `$this`. Invalid input throws `Yb\Typesense\Exceptions\Query\QueryProcessingException` (see [Validation](validation-and-transformation.md)).

---

# `Yb\Typesense\Data\Query\Query`

```php
public function __construct(string $collection)
```

## Accessors

| Method | Signature | Description |
|---|---|---|
| `getCollectionName` | `getCollectionName(): string` | Target collection. |
| `getParameters` | `getParameters(): QueryParameter` | The parameter bag being built. |

## Search term

**`search`** `search(QuerySearch $search): self`

Stores the search term and matching mode. **Throws** `QueryProcessingException` if the term or its mode list is invalid.

```php
$query->search(new QuerySearch('john'));                          // prefix: true
$query->search(new QuerySearch('john', QuerySearchTypeEnum::EXACT)); // prefix: false
```

## Filters

**`filterBy`** `filterBy(QueryFilter $filter): self`

Appends a filter (the filter is cloned). The field comes from the filter object. **Throws** `QueryProcessingException` for an invalid field name.

```php
$query
  ->filterBy(new QueryFilter('status', 'active', QueryFilterTypeEnum::EXACT))
  ->filterBy(new QueryFilter('price', [10, 50], QueryFilterTypeEnum::RANGE, QueryFilterConditionEnum::AND));
```

## Projection and sorting

| Method | Signature | Stored parameter |
|---|---|---|
| `include` | `include(QueryInclude $include): self` | `include_fields` (appended) |
| `sortBy` | `sortBy(QuerySort $sort): self` | `sort_by` (max 3; **throws** `QueryProcessingException` beyond that) |

```php
$query
  ->include(new QueryInclude('title'))
  ->include(new QueryInclude('$countries(name)', QueryIncludeStrategyEnum::MERGE))
  ->sortBy(new QuerySort('created_at', QuerySortTypeEnum::DESC));
```

### Related collections

**`with`** `with(QueryRelation ...$relations): self`

Loads related collection data into every hit by appending `$collection(fields)` selectors to `include_fields`. The related collection must be reachable through a `reference` field in the schema; the relation's strategy controls how the joined document is merged (`merge`, `nest`, `nest_array`).

```php
$query->with(
  new QueryRelation('authors', ['name'], QueryIncludeStrategyEnum::MERGE),
  new QueryRelation('genres', '*', QueryIncludeStrategyEnum::NEST),
);
// include_fields = "$authors(name, strategy:merge),$genres(*, strategy:nest)"
```

See [Relationships](relationships.md) for the full guide, including join filters and sorts.

## Pagination

| Method | Signature | Effect |
|---|---|---|
| `limit` | `limit(int $limit): self` | Sets `limit`, removes `paginate`; **throws** for `< 0` |
| `offset` | `offset(int $offset): self` | Sets `offset`, removes `paginate`; **throws** for `< 0` |
| `paginate` | `paginate(QueryPaginate $paginate): self` | Sets `page`/`per_page`, removes `limit`/`offset`; **throws** for `page < 1` or `per_page` outside 1–250 |

```php
$query->paginate(new QueryPaginate(perPage: 20, page: 2));
$query->offset(40)->limit(20); // switches to offset pagination
```

## Field lists

All of these append to their parameter, preserving order and removing duplicates.

| Method | Signature | Parameter |
|---|---|---|
| `queryBy` | `queryBy(array\|string $field): self` | `query_by` |
| `excludeFields` | `excludeFields(array\|string $field): self` | `exclude_fields` |
| `highlightFields` | `highlightFields(array\|string $field): self` | `highlight_fields` |
| `highlightFullFields` | `highlightFullFields(array\|string $field): self` | `highlight_full_fields` |
| `groupBy` | `groupBy(array\|string $field): self` | `group_by` |

```php
$query->queryBy(['title', 'description'])->queryBy('tags'); // title,description,tags
```

## Weights

**`queryByWeights`** `queryByWeights(array|string $weights): self`

Accepts `[10, 20]` or `'10,20'`. **Throws** `QueryProcessingException` when a weight is not an integer 0–127 or the count differs from `query_by`.

```php
$query->queryBy(['title', 'body'])->queryByWeights('10,20');
// ['query_by_weights' => [10, 20]]
```

## Highlighting

| Method | Signature | Rendered parameter | Effect |
|---|---|---|---|
| `highlightAffixNumTokens` | `highlightAffixNumTokens(int $tokens): self` | `highlight_affix_num_tokens` | Tokens of context around each snippet; **throws** for `< 0`. `8` widens snippets and returns more text. |
| `highlightStartTag` | `highlightStartTag(string $tag): self` | `highlight_start_tag` | Opening tag around highlighted text; **throws** for a blank string. |
| `highlightEndTag` | `highlightEndTag(string $tag): self` | `highlight_end_tag` | Closing tag; **throws** for a blank string. |
| `snippetThreshold` | `snippetThreshold(int $threshold): self` | `snippet_threshold` | Fields at or below this length are highlighted in full; **throws** for `< 0`. |
| `enableHighlightV1` | `enableHighlightV1(bool $enable = true): self` | `enable_highlight_v1` | Adds the legacy `highlights` array to hits when `true`. |

```php
$query->highlightStartTag('<mark>')->highlightEndTag('</mark>');
// ['highlight_start_tag' => '<mark>', 'highlight_end_tag' => '</mark>']
```

## Grouping

| Method | Signature | Rendered parameter | Effect |
|---|---|---|---|
| `groupLimit` | `groupLimit(int $limit = 3): self` | `group_limit` | Max hits per group; **throws** for `< 1`. |
| `groupMissingValues` | `groupMissingValues(bool $missingValues = true): self` | `group_missing_values` | Collect null group values into one group. |
| `groupMaxCandidates` | `groupMaxCandidates(int $candidates): self` | `group_max_candidates` | Candidates evaluated before picking per group; **throws** for `< 1`. Higher values improve grouped accuracy at extra cost. |

```php
$query->groupBy('category')->groupLimit(3)->groupMaxCandidates(200)->groupMissingValues();
```

## Conditional building

**`when`** `when(mixed $condition, callable $callback): self`

Runs `$callback($this, $condition)` only when `$condition` is truthy.

```php
$query->when($request->search, fn (Query $q, string $term) => $q->search(new QuerySearch($term)));
```

---

# `Yb\Typesense\Data\Query\QueryFilter`

One `filter_by` fragment.

```php
public function __construct(
  string $field,
  string|int|float|bool|array $value,
  QueryFilterTypeEnum $type = QueryFilterTypeEnum::DEFAULT,
  QueryFilterConditionEnum $condition = QueryFilterConditionEnum::AND
)
```

| Method | Signature |
|---|---|
| `getField` / `setField` | `getField(): string` / `setField(string $field): self` (trimmed; validated when added to a `Query`) |
| `getValue` / `setValue` | `getValue(): string\|int\|float\|bool\|array` / `setValue(string\|int\|float\|bool\|array $value): self` |
| `getType` / `setType` | `getType(): QueryFilterTypeEnum` / `setType(QueryFilterTypeEnum $type): self` |
| `getCondition` / `setCondition` | `getCondition(): QueryFilterConditionEnum` / `setCondition(QueryFilterConditionEnum $condition): self` |

---

# `Yb\Typesense\Data\Query\QueryInclude`

One `include_fields` entry.

```php
public function __construct(string $field, ?QueryIncludeStrategyEnum $strategy = null)
```

| Method | Signature |
|---|---|
| `getField` / `setField` | `getField(): string` / `setField(string $field): self` |
| `getStrategy` / `setStrategy` | `getStrategy(): ?QueryIncludeStrategyEnum` / `setStrategy(?QueryIncludeStrategyEnum $strategy): self` |

---

# `Yb\Typesense\Data\Query\QueryPaginate`

Page-based pagination.

```php
public function __construct(int $perPage = 10, int $page = 1)
```

| Method | Signature | Description |
|---|---|---|
| `setPerPage` / `getPerPage` | `setPerPage(int $perPage): self` / `getPerPage(): int` | Expected 1–250 (validated by `Query::paginate()`). |
| `setPage` / `getPage` | `setPage(int $page): self` / `getPage(): int` | Expected `>= 1`. |
| `toArray` | `toArray(): array{page: int, per_page: int}` | Wire format. |

---

# `Yb\Typesense\Data\Query\QueryParameter`

The parameter bag keyed by `QueryParameterEnum`.

| Method | Signature | Description |
|---|---|---|
| `set` | `set(QueryParameterEnum $key, mixed $value): self` | Store; `null` removes. |
| `get` | `get(QueryParameterEnum $key, mixed $default = null): mixed` | Read with fallback. |
| `has` | `has(QueryParameterEnum $key): bool` | Whether set. |
| `remove` | `remove(QueryParameterEnum $key): self` | Unset. |
| `merge` | `merge(self\|array $parameters): self` | Merge enum-keyed values. |
| `reset` | `reset(): self` | Clear all. |
| `toArray` | `toArray(): array` | Parameters exactly as stored, without defaults. |
| `toRawArray` | `toRawArray(): array` | Same, but defaults `q` to `*`; internal escape hatch, rendered by the transformer. |

---

# `Yb\Typesense\Data\Query\QuerySearch`

The `q` term and matching mode.

```php
public function __construct(
  string $term = '*',
  QuerySearchTypeEnum|array $type = QuerySearchTypeEnum::DEFAULT
)
```

| Method | Signature | Description |
|---|---|---|
| `setTerm` / `getTerm` | `setTerm(string $term): self` / `getTerm(): string` | Trimmed term. |
| `setType` / `getType` | `setType(QuerySearchTypeEnum\|array $type): self` / `getType(): QuerySearchTypeEnum\|array` | One mode for all fields, or one per `query_by` field. |
| `isWildcard` | `isWildcard(): bool` | `term === ''` or `term === '*'`. |

The transformer maps `DEFAULT` → `prefix: true`, `EXACT` → `prefix: false`, and a list to a comma-separated `true,false,...` string.

---

# `Yb\Typesense\Data\Query\QuerySort`

One `sort_by` rule.

```php
public function __construct(string $field, QuerySortTypeEnum $type = QuerySortTypeEnum::ASC)
```

| Method | Signature |
|---|---|
| `getField` / `setField` | `getField(): string` / `setField(string $field): self` |
| `getType` / `setType` | `getType(): QuerySortTypeEnum` / `setType(QuerySortTypeEnum $type): self` |

---

# `Yb\Typesense\Data\Query\QueryRelation`

Describes one related collection loaded into hits. Consumed by `Query::with()`.

```php
public function __construct(
  string $collection,
  array|string $fields = '*',
  ?QueryIncludeStrategyEnum $strategy = null
)
```

| Method | Signature | Description |
|---|---|---|
| `getCollection` / `setCollection` | `getCollection(): string` / `setCollection(string $collection): self` | Related collection name (trimmed). |
| `getFields` / `setFields` | `getFields(): array\|string` / `setFields(array\|string $fields): self` | Fields to return, or `*` for all. |
| `getStrategy` / `setStrategy` | `getStrategy(): ?QueryIncludeStrategyEnum` / `setStrategy(?QueryIncludeStrategyEnum $strategy): self` | Merge strategy. |
| `toSelector` | `toSelector(): string` | `$authors(name,role)` without the strategy. |
| `toInclude` | `toInclude(): QueryInclude` | Selector plus strategy as an include entry. |

Validation happens in `TypesenseQueryValidator::validateRelation()` when the relation is passed to `Query::with()`: the collection name must be non-empty, and fields must be `*` or a non-empty list of plain field names.

Next: [Validation and transformation](validation-and-transformation.md) · [Enums and reference](enums-and-reference.md)
