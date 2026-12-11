<?php

namespace Yb\Typesense\Data\Query;

use Yb\Typesense\Enums\Query\QueryFilterConditionEnum;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;
use Yb\Typesense\Enums\Query\QueryIncludeStrategyEnum;
use Yb\Typesense\Enums\Query\QueryParameterEnum;
use Yb\Typesense\Enums\Query\QuerySearchTypeEnum;
use Yb\Typesense\Enums\Query\QuerySortTypeEnum;

/**
 * Fluent query builder for constructing Typesense search parameters
 * targeting a specific collection.
 */
class Query
{
  /**
   * Container holding all configured Typesense query parameters.
   *
   * @var QueryParameter
   */
  private QueryParameter $parameters;

  /**
   * Name of the target Typesense collection.
   *
   * @var string
   */
  private string $collection;

  /**
   * Initialize a new search query instance for a given Typesense collection.
   *
   * @param string $collection The name of the collection to query.
   */
  public function __construct(
    string $collection
  ) {
    $this->collection = $collection;
    $this->parameters = new QueryParameter();
  }

  /**
   * Retrieve the name of the target Typesense collection.
   *
   * @return string
   */
  public function getCollectionName(): string
  {
    return $this->collection;
  }

  /**
   * Retrieve the compiled parameter bag containing all query options.
   *
   * @return QueryParameter
   */
  public function getParameters(): QueryParameter
  {
    return $this->parameters;
  }

  /**
   * Set the full-text search query (`q`) and token matching mode (`prefix`).
   *
   * When omitted, the query compiler falls back to a match-all browse query (`q = '*'`).
   *
   * @param string              $term The search text to query (defaults to `*` for match-all).
   * @param QuerySearchTypeEnum $type Token matching mode: `DEFAULT` for typeahead prefix matching,
   *                                  or `EXACT` for whole-token matching.
   * @return self
   */
  public function search(
    string $term = '*',
    QuerySearchTypeEnum $type = QuerySearchTypeEnum::DEFAULT
  ): self {
    $this->parameters->set(
      QueryParameterEnum::QUERY,
      new QuerySearch($term, $type)
    );
    return $this;
  }

  /**
   * Append a filtering condition (`filter_by`) to narrow down matching documents.
   *
   * Multiple calls stack filters together using the specified logical condition (AND/OR).
   *
   * @param string                        $field     The document field name to filter on.
   * @param string|int|float|bool|array   $value     The value(s) to match against.
   * @param QueryFilterTypeEnum           $type      The comparison operator/matching strategy (e.g., exact, range).
   * @param QueryFilterConditionEnum      $condition Logical operator chaining this filter with previous ones (AND/OR).
   * @return self
   */
  public function filterBy(
    string $field,
    string|int|float|bool|array $value,
    QueryFilterTypeEnum $type = QueryFilterTypeEnum::DEFAULT ,
    QueryFilterConditionEnum $condition = QueryFilterConditionEnum::AND
  ): self {
    $existingFilters = $this->parameters->get(QueryParameterEnum::FILTER_BY, []);
    $existingFilters[] = new QueryFilter(
      $field,
      $value,
      $type,
      $condition
    );
    $this->parameters->set(QueryParameterEnum::FILTER_BY, $existingFilters);
    return $this;
  }

  /**
   * Append an OR filtering condition (`filter_by`) to broaden matching documents.
   *
   * @param string                      $field The document field name to filter on.
   * @param string|int|float|bool|array $value The value(s) to match against.
   * @param QueryFilterTypeEnum         $type  The comparison operator/matching strategy.
   * @return self
   */
  public function orFilterBy(
    string $field,
    string|int|float|bool|array $value,
    QueryFilterTypeEnum $type = QueryFilterTypeEnum::DEFAULT
  ): self {
    return $this->filterBy($field, $value, $type, QueryFilterConditionEnum::OR);
  }

  /**
   * Specify a document field or referenced collection field to return (`include_fields`).
   *
   * Controls which fields are projected into the returned search hits to reduce payload size
   * or resolve joined reference fields.
   *
   * @param string                        $field    The field name or reference expression to include.
   * @param QueryIncludeStrategyEnum|null $strategy Optional inclusion strategy for nested or referenced fields.
   * @return self
   */
  public function include(
    string $field,
    ?QueryIncludeStrategyEnum $strategy = null
  ): self {
    $existingIncludes = $this->parameters->get(QueryParameterEnum::INCLUDE_FIELDS, []);
    $existingIncludes[] = new QueryInclude(
      $field,
      $strategy
    );
    $this->parameters->set(QueryParameterEnum::INCLUDE_FIELDS, $existingIncludes);
    return $this;
  }

  /**
   * Append a sorting rule (`sort_by`) to order the search results.
   *
   * Multiple calls define tie-breaking sort priorities in the order they are added.
   *
   * @param string            $field The numeric, string, or special field (e.g., `_text_match`) to sort by.
   * @param QuerySortTypeEnum $type  The sort direction (`ASC` or `DESC`).
   * @return self
   */
  public function sortBy(
    string $field,
    QuerySortTypeEnum $type = QuerySortTypeEnum::ASC
  ): self {
    $existingSorting = $this->parameters->get(QueryParameterEnum::SORT_BY, []);
    $existingSorting[] = new QuerySort(
      $field,
      $type
    );
    $this->parameters->set(QueryParameterEnum::SORT_BY, $existingSorting);
    return $this;
  }

  /**
   * Set the maximum number of hits to fetch (`limit`).
   *
   * Typically paired with `offset()` for offset-based pagination.
   *
   * @param int $limit Maximum number of results to return.
   * @return self
   */
  public function limit(int $limit): self
  {
    # Remove pagination because it does not supported with the limit
    $this->parameters->remove(QueryParameterEnum::PAGINATE);

    $this->parameters->set(QueryParameterEnum::LIMIT, $limit);
    return $this;
  }

  /**
   * Set the number of matching results to skip before returning hits (`offset`).
   *
   * Typically paired with `limit()` for offset-based pagination.
   *
   * @param int $offset Number of initial hits to bypass.
   * @return self
   */
  public function offset(int $offset): self
  {
    # Remove pagination because it does not supported with the offset
    $this->parameters->remove(QueryParameterEnum::PAGINATE);

    $this->parameters->set(QueryParameterEnum::OFFSET, $offset);
    return $this;
  }

  /**
   * Configure page-based pagination (`page` and `per_page`).
   *
   * @param int $perPage Number of results per page (1-250).
   * @param int $page    1-based page number to retrieve.
   * @return self
   */
  public function paginate(int $perPage = 15, int $page = 1): self
  {
    # Remove limit and offset because it does not supported with pagination.
    $this->parameters->remove(QueryParameterEnum::LIMIT);
    $this->parameters->remove(QueryParameterEnum::OFFSET);

    $this->parameters->set(
      QueryParameterEnum::PAGINATE,
      new QueryPaginate($perPage, $page)
    );
    return $this;
  }

  /**
   * Specify one or more indexed fields (`query_by`) to search against when executing a full-text query (`q`).
   *
   * Fields are evaluated in priority order—matches found in earlier fields carry higher
   * relevance weight in Typesense ranking than matches in later fields. Calling this method
   * multiple times appends new fields while preserving their initial priority order.
   *
   * @param array<int, string>|string $field A single field name or an ordered list of field names.
   * @return self
   */
  public function queryBy(array|string $field): self
  {
    $existingFields = $this->parameters->get(QueryParameterEnum::QUERY_BY, []);

    if (is_array($field)) {
      $existingFields = array_merge($existingFields, $field);
    } else {
      $existingFields[] = $field;
    }

    $this->parameters->set(
      QueryParameterEnum::QUERY_BY,
      array_values(array_unique($existingFields))
    );

    return $this;
  }

  /**
   * Conditionally apply query modifications when a given condition evaluates to truthy.
   *
   * Useful for dynamically chaining filters, sorting, or pagination from request inputs
   * without breaking the fluent query builder chain.
   *
   * @param mixed                        $condition Truthy value or expression determining whether the callback runs.
   * @param callable(self, mixed): mixed $callback  Callback receiving the current query builder instance and condition value.
   * @return self
   */
  public function when(mixed $condition, callable $callback): self
  {
    if ($condition) {
      $callback($this, $condition);
    }

    return $this;
  }
}
