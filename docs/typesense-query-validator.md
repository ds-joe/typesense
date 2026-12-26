# TypesenseQueryValidator

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Validators\TypesenseQueryValidator</span>
  <span class="doc-kind-pill">Static Validator</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="validation-and-transformation.md">Validation & Transformation</a> guide.</p>
</div>

Static assertion-only validator for all query parameters. Every method returns `void` on valid input and throws `QueryProcessingException` on invalid input.

## Method Reference

| Method *(all static)* | Parameters | Return Type | Rule Enforced |
|---|---|---|---|
| `validateSearch` | `mixed` `$search` | `void` | Must be `QuerySearch` |
| `validateSearchTypes` | `mixed` `$type` | `void` | `QuerySearchTypeEnum` or non-empty list of them |
| `validateQueryBy` | `mixed` `$fields` | `void` | Non-empty array of non-empty strings |
| `validateQueryByRequired` | `string` `$query`, `?string` `$queryBy` | `void` | Non-`'*'` term requires `query_by` |
| `validateFilters` | `mixed` `$filters` | `void` | Non-empty list of valid `QueryFilter` instances |
| `validateFilterField` | `mixed` `$field` | `void` | Matches `/^[A-Za-z0-9_.$-]+$/` |
| `validateQueries` | `mixed` `$queries` | `void` | Non-empty array of `Query` instances |
| `validateFilterValue` | `QueryFilter` `$filter` | `void` | Matches shape required by `QueryFilterTypeEnum` |
| `validateScalarOrList` | `mixed` `$value` | `void` | Scalar or non-empty scalar list |
| `validateList` | `mixed` `$value` | `void` | Non-empty array of scalars |
| `validateRange` | `mixed` `$value` | `void` | Array of exactly 2 scalars |
| `validateComparable` | `mixed` `$value` | `void` | `int`, `float`, or numeric string |
| `validateQueryByWeights` | `mixed` `$weights`, `?array<int, string>` `$queryBy` | `void` | Integers `0`–`127`, matching `query_by` length |
| `validateFieldList` | `mixed` `$fields`, `string` `$label` | `void` | Non-empty list of non-empty strings |
| `validateNonNegativeInt` | `mixed` `$value`, `string` `$label` | `void` | Integer `>= 0` |
| `validatePositiveInt` | `mixed` `$value`, `string` `$label` | `void` | Integer `>= 1` |
| `validateNonEmptyString` | `mixed` `$value`, `string` `$label` | `void` | Non-empty non-whitespace string |
| `validateBool` | `mixed` `$value`, `string` `$label` | `void` | Strict boolean |
| `validateSorts` | `mixed` `$sorts` | `void` | Non-empty list of 1–3 `QuerySort` instances |
| `validateRelation` | `QueryRelation` `$relation` | `void` | Valid collection name & field list (`*` or no `(),`) |
| `validateIncludes` | `mixed` `$includes` | `void` | Non-empty list of `QueryInclude` instances |
| `validatePagination` | `mixed` `$paginate` | `void` | `QueryPaginate`, `perPage` `1`–`250`, `page >= 1` |
| `validateBatchSize` | `int` `$batchSize` | `void` | Integer `>= 1` |
| `validateFilterExpression` | `?string` `$filterBy` | `void` | `null` or non-whitespace string |
| `validateFieldNames` | `array` `$fields` | `void` | Every entry is a non-empty string |
