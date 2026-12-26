# Enums & Class Index

Complete index of all **37** public classes, enums, and exceptions in `Yb\Typesense\`. Every name links directly to its dedicated documentation page.

## Core & Connection

| Class | Namespace | Description |
|---|---|---|
| `Typesense` | `Yb\Typesense` | Top-level facade wiring connection, validator, transformer, and repository |
| `Connection` | `Yb\Typesense\Data\Connection` | Lazy lifecycle manager for the underlying `Typesense\Client` |
| `ConnectionConfig` | `Yb\Typesense\Data\Connection` | Immutable, validated client configuration |

## Repositories

| Class | Namespace | Description |
|---|---|---|
| `TypesenseRepository` | `Yb\Typesense\Repositories` | Master aggregator exposing collection and document repositories |
| `TypesenseCollectionRepository` | `Yb\Typesense\Repositories` | Create, retrieve, alter (`PATCH`), clone, list, and delete collections |
| `TypesenseDocumentRepository` | `Yb\Typesense\Repositories` | Search, multi-search, CRUD, bulk import/export documents |

## Schema Models

| Class | Namespace | Description |
|---|---|---|
| `Collection` | `Yb\Typesense\Data\Schema` | Collection schema definition and `toArray()` payload builder |
| `Field` | `Yb\Typesense\Data\Schema` | Single field schema definition with indexing, facet, sort, and vector options |
| `CollectionAlteration` | `Yb\Typesense\Data\Schema` | Immutable ordered `PATCH` schema diff |

## Query Builder & DTOs

| Class | Namespace | Description |
|---|---|---|
| `Query` | `Yb\Typesense\Data\Query` | Fluent search query builder |
| `QueryParameter` | `Yb\Typesense\Data\Query` | Enum-keyed query parameter bag |
| `QuerySearch` | `Yb\Typesense\Data\Query` | Search term (`q`) and prefix matching mode |
| `QueryFilter` | `Yb\Typesense\Data\Query` | Single filter fragment (`field`, `value`, `type`, `condition`) |
| `QuerySort` | `Yb\Typesense\Data\Query` | Single sort rule (`field`, direction) |
| `QueryInclude` | `Yb\Typesense\Data\Query` | Returned field or joined selector with optional strategy |
| `QueryRelation` | `Yb\Typesense\Data\Query` | Related collection loader (`$collection(fields)`) |
| `QueryPaginate` | `Yb\Typesense\Data\Query` | Page-based pagination (`per_page`, `page`) |
| `DocumentImportParameter` | `Yb\Typesense\Data\Query` | Bulk import options (`action`, `batch_size`, echo flags, `dirty_values`) |
| `DocumentExportParameter` | `Yb\Typesense\Data\Query` | Export options (`filter_by`, `include_fields`, `exclude_fields`) |

## Transformers & Validators

| Class | Namespace | Description |
|---|---|---|
| `TypesenseTransformer` | `Yb\Typesense\Transformers` | Master transformer exposing `query()` |
| `TypesenseQueryTransformer` | `Yb\Typesense\Transformers` | Compiles `Query` and DTOs into Typesense API arrays/expressions |
| `TypesenseValidator` | `Yb\Typesense\Validators` | Master validator exposing `query()` and `schema()` |
| `TypesenseQueryValidator` | `Yb\Typesense\Validators` | Static query assertion helpers throwing `QueryProcessingException` |
| `TypesenseSchemaValidator` | `Yb\Typesense\Validators` | Static schema assertion helpers throwing `InvalidArgumentException` |

## Enums

| Enum | Backing | Cases |
|---|---|---|
| `FieldTypeEnum` | `string` | 18 Typesense schema field types + `isTextSearchable()` |
| `QueryParameterEnum` | `string` | 22 supported Typesense search parameter keys |
| `QuerySearchTypeEnum` | `string` | `DEFAULT`, `EXACT` |
| `QueryFilterTypeEnum` | `string` | 10 filter operators + `operator()`, `isComparison()` |
| `QueryFilterConditionEnum` | `string` | `AND`, `OR` + `toQueryString()` |
| `QuerySortTypeEnum` | `string` | `ASC`, `DESC` + `toQueryString()` |
| `QueryIncludeStrategyEnum` | `string` | `MERGE`, `NEST`, `NEST_ARRAY` + `toQueryString()` |
| `DocumentImportActionEnum` | `string` | `CREATE`, `UPDATE`, `UPSERT`, `EMPLACE` |
| `DocumentImportDirtyValuesEnum` | `string` | `COERCE_OR_REJECT`, `COERCE_OR_DROP`, `DROP`, `REJECT` |

## Exceptions

| Exception | HTTP Code | Description |
|---|---|---|
| `QueryProcessingException` | — | Invalid query parameter or expression |
| `TypesenseCollectionAlreadyExistsException` | `409` | Collection already exists on create/clone |
| `TypesenseCollectionNotFoundException` | `404` | Collection does not exist |
| `TypesenseDocumentNotFoundException` | `404` | Document ID does not exist in collection |
