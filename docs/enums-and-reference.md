# Enums and reference

## Enums

### `Yb\Typesense\Enums\Query\QueryParameterEnum`

Keys of the query parameter bag (`string`-backed). The transformer reads these keys.

| Case | Value | Case | Value |
|---|---|---|---|
| `QUERY` | `q` | `FILTER_BY` | `filter_by` |
| `QUERY_BY` | `query_by` | `SORT_BY` | `sort_by` |
| `PREFIX` | `prefix` | `INCLUDE_FIELDS` | `include_fields` |
| `PAGINATE` | `paginate` | `OFFSET` | `offset` |
| `LIMIT` | `limit` | `QUERY_BY_WEIGHTS` | `query_by_weights` |
| `EXCLUDE_FIELDS` | `exclude_fields` | `HIGHLIGHT_FIELDS` | `highlight_fields` |
| `HIGHLIGHT_FULL_FIELDS` | `highlight_full_fields` | `HIGHLIGHT_AFFIX_NUM_TOKENS` | `highlight_affix_num_tokens` |
| `HIGHLIGHT_START_TAG` | `highlight_start_tag` | `HIGHLIGHT_END_TAG` | `highlight_end_tag` |
| `SNIPPET_THRESHOLD` | `snippet_threshold` | `ENABLE_HIGHLIGHT_V1` | `enable_highlight_v1` |
| `GROUP_BY` | `group_by` | `GROUP_LIMIT` | `group_limit` |
| `GROUP_MISSING_VALUES` | `group_missing_values` | `GROUP_MAX_CANDIDATES` | `group_max_candidates` |

### `Yb\Typesense\Enums\Query\QueryFilterConditionEnum`

| Case | Value | `toQueryString()` |
|---|---|---|
| `AND` | `and` | `&&` |
| `OR` | `or` | `\|\|` |

### `Yb\Typesense\Enums\Query\QueryFilterTypeEnum`

| Case | Value | `operator()` |
|---|---|---|
| `DEFAULT` | `default` | `:` |
| `EXACT` | `exact` | `:=` |
| `RANGE` | `range` | `:` |
| `IN` | `in` | `:` |
| `NOT_EQUAL` | `not_equal` | `:!=` |
| `NOT` | `not` | `:!` |
| `GREATER_THAN` | `greater_than` | `:>` |
| `GREATER_THAN_OR_EQUAL` | `greater_than_or_equal` | `:>=` |
| `LESS_THAN` | `less_than` | `:<` |
| `LESS_THAN_OR_EQUAL` | `less_than_or_equal` | `:<=` |

`isComparison(): bool` is `true` for the four numeric comparison cases.

### `Yb\Typesense\Enums\Query\QueryIncludeStrategyEnum`

| Case | Value | `toQueryString()` |
|---|---|---|
| `MERGE` | `merge` | `strategy:merge` |
| `NEST` | `nest` | `strategy:nest` |
| `NEST_ARRAY` | `nest_array` | `strategy:nest_array` |

### `Yb\Typesense\Enums\Query\QuerySearchTypeEnum`

| Case | Value | Prefix behavior |
|---|---|---|
| `DEFAULT` | `default` | `prefix: true` (typeahead) |
| `EXACT` | `exact` | `prefix: false` (whole token) |

### `Yb\Typesense\Enums\Query\QuerySortTypeEnum`

| Case | Value | `toQueryString()` |
|---|---|---|
| `ASC` | `asc` | `asc` |
| `DESC` | `desc` | `desc` |

### `Yb\Typesense\Enums\Schema\FieldTypeEnum`

See [Collections § FieldTypeEnum](collections.md): 18 cases plus `isTextSearchable()`.

### `Yb\Typesense\Enums\Document\DocumentImportActionEnum`

See [Documents § DocumentImportActionEnum](documents.md): `CREATE`, `UPDATE`, `UPSERT`, `EMPLACE`.

### `Yb\Typesense\Enums\Document\DocumentImportDirtyValuesEnum`

See [Documents § DocumentImportDirtyValuesEnum](documents.md): `COERCE_OR_REJECT`, `COERCE_OR_DROP`, `DROP`, `REJECT`.

---

## Class index

Every class in `src/` and where it is documented.

| Class | Namespace | Documented in |
|---|---|---|
| `Typesense` | `Yb\Typesense` | [Getting started](getting-started.md) |
| `Connection` | `Yb\Typesense\Data\Connection` | [Getting started](getting-started.md) |
| `ConnectionConfig` | `Yb\Typesense\Data\Connection` | [Getting started](getting-started.md) |
| `Collection` | `Yb\Typesense\Data\Schema` | [Collections](collections.md) |
| `Field` | `Yb\Typesense\Data\Schema` | [Collections](collections.md) |
| `CollectionAlteration` | `Yb\Typesense\Data\Schema` | [Collections](collections.md) |
| `Query` | `Yb\Typesense\Data\Query` | [Queries](queries.md) |
| `QueryFilter` | `Yb\Typesense\Data\Query` | [Queries](queries.md) |
| `QueryInclude` | `Yb\Typesense\Data\Query` | [Queries](queries.md) |
| `QueryPaginate` | `Yb\Typesense\Data\Query` | [Queries](queries.md) |
| `QueryParameter` | `Yb\Typesense\Data\Query` | [Queries](queries.md) |
| `QueryRelation` | `Yb\Typesense\Data\Query` | [Queries](queries.md) |
| `QuerySearch` | `Yb\Typesense\Data\Query` | [Queries](queries.md) |
| `QuerySort` | `Yb\Typesense\Data\Query` | [Queries](queries.md) |
| `DocumentImportParameter` | `Yb\Typesense\Data\Query` | [Documents](documents.md) |
| `DocumentExportParameter` | `Yb\Typesense\Data\Query` | [Documents](documents.md) |
| `TypesenseRepository` | `Yb\Typesense\Repositories` | [Getting started](getting-started.md) |
| `TypesenseCollectionRepository` | `Yb\Typesense\Repositories` | [Collections](collections.md) |
| `TypesenseDocumentRepository` | `Yb\Typesense\Repositories` | [Documents](documents.md) |
| `TypesenseTransformer` | `Yb\Typesense\Transformers` | [Validation and transformation](validation-and-transformation.md) |
| `TypesenseQueryTransformer` | `Yb\Typesense\Transformers` | [Validation and transformation](validation-and-transformation.md) |
| `TypesenseValidator` | `Yb\Typesense\Validators` | [Validation and transformation](validation-and-transformation.md) |
| `TypesenseQueryValidator` | `Yb\Typesense\Validators` | [Validation and transformation](validation-and-transformation.md) |
| `TypesenseSchemaValidator` | `Yb\Typesense\Validators` | [Validation and transformation](validation-and-transformation.md) |
| `QueryProcessingException` | `Yb\Typesense\Exceptions\Query` | [Validation and transformation](validation-and-transformation.md) |
| `TypesenseCollectionNotFoundException` | `Yb\Typesense\Exceptions\Schema` | [Collections](collections.md) |
| `TypesenseCollectionAlreadyExistsException` | `Yb\Typesense\Exceptions\Schema` | [Collections](collections.md) |
| `TypesenseDocumentNotFoundException` | `Yb\Typesense\Exceptions\Document` | [Documents](documents.md) |
| `QueryParameterEnum` | `Yb\Typesense\Enums\Query` | This page |
| `QueryFilterConditionEnum` | `Yb\Typesense\Enums\Query` | This page |
| `QueryFilterTypeEnum` | `Yb\Typesense\Enums\Query` | This page |
| `QueryIncludeStrategyEnum` | `Yb\Typesense\Enums\Query` | This page |
| `QuerySearchTypeEnum` | `Yb\Typesense\Enums\Query` | This page |
| `QuerySortTypeEnum` | `Yb\Typesense\Enums\Query` | This page |
| `FieldTypeEnum` | `Yb\Typesense\Enums\Schema` | [Collections](collections.md) |
| `DocumentImportActionEnum` | `Yb\Typesense\Enums\Document` | [Documents](documents.md) |
| `DocumentImportDirtyValuesEnum` | `Yb\Typesense\Enums\Document` | [Documents](documents.md) |
