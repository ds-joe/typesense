<?php

namespace Yb\Typesense\Data\Query;

use Yb\Typesense\Enums\Query\QueryIncludeStrategyEnum;
use Yb\Typesense\Enums\Query\QueryParameterEnum;
use Yb\Typesense\Exceptions\Query\QueryProcessingException;
use Yb\Typesense\Validators\TypesenseQueryValidator;

/**
 * Fluent query builder for constructing Typesense search parameters
 * targeting a specific collection.
 *
 * Input validation is delegated to {@see TypesenseQueryValidator}; the builder
 * only records parameters.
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
   * @param QuerySearch $search The search term and its token matching mode.
   * @return self
   * @throws QueryProcessingException If the search term or its matching mode is invalid.
   */
  public function search(QuerySearch $search): self
  {
    TypesenseQueryValidator::validateSearch($search);
    TypesenseQueryValidator::validateSearchTypes($search->getType());

    $this->parameters->set(
      QueryParameterEnum::QUERY,
      $search
    );
    return $this;
  }

  /**
   * Append a filtering condition (`filter_by`) to narrow down matching documents.
   *
   * Multiple calls stack filters together using each filter's logical
   * condition (AND/OR).
   *
   * @param QueryFilter $filter The filter holding the field, value, type and condition.
   * @return self
   * @throws QueryProcessingException If the filter field is invalid.
   */
  public function filterBy(QueryFilter $filter): self
  {
    # Clone so the caller's filter object is never mutated.
    $filter = clone $filter;

    $existingFilters = $this->parameters->get(QueryParameterEnum::FILTER_BY, []);
    $existingFilters[] = $filter;

    # Validate the resulting list, including each filter's field name.
    TypesenseQueryValidator::validateFilters($existingFilters);

    $this->parameters->set(QueryParameterEnum::FILTER_BY, $existingFilters);
    return $this;
  }

  /**
   * Specify a document field or referenced collection field to return (`include_fields`).
   *
   * Multiple calls append entries while preserving their order.
   *
   * @param QueryInclude $include The include holding the field and merge strategy.
   * @return self
   */
  public function include(QueryInclude $include): self
  {
    # Clone so the caller's include object is never mutated.
    $include = clone $include;

    $existingIncludes = $this->parameters->get(QueryParameterEnum::INCLUDE_FIELDS, []);
    $existingIncludes[] = $include;
    $this->parameters->set(QueryParameterEnum::INCLUDE_FIELDS, $existingIncludes);
    return $this;
  }

  /**
   * Load related collection data into each hit (`$collection(fields)`).
   *
   * Each relation is validated and appended as an `include_fields` selector;
   * the relation's strategy controls how the joined document is merged.
   *
   * @param QueryRelation ...$relations The relations to load.
   * @return self
   * @throws QueryProcessingException If a relation is invalid.
   * @example
   *   $query->with(new QueryRelation('authors', ['name'], QueryIncludeStrategyEnum::MERGE))
   *     => ['include_fields' => '$authors(name, strategy:merge)']
   */
  public function with(QueryRelation ...$relations): self
  {
    foreach ($relations as $relation) {
      TypesenseQueryValidator::validateRelation($relation);
      $this->include($relation->toInclude());
    }

    return $this;
  }

  /**
   * Append a sorting rule (`sort_by`) to order the search results.
   *
   * Multiple calls define tie-breaking sort priorities in the order they are
   * added; Typesense accepts at most 3.
   *
   * @param QuerySort $sort The sort holding the field and direction (`ASC` or `DESC`).
   * @return self
   * @throws QueryProcessingException If the resulting sort list is invalid or exceeds 3 fields.
   */
  public function sortBy(QuerySort $sort): self
  {
    # Clone so the caller's sort object is never mutated.
    $sort = clone $sort;

    $existingSorting = $this->parameters->get(QueryParameterEnum::SORT_BY, []);
    $existingSorting[] = $sort;

    TypesenseQueryValidator::validateSorts($existingSorting);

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
   * @throws QueryProcessingException If the limit is negative.
   */
  public function limit(int $limit): self
  {
    TypesenseQueryValidator::validateNonNegativeInt($limit, 'limit');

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
   * @throws QueryProcessingException If the offset is negative.
   */
  public function offset(int $offset): self
  {
    TypesenseQueryValidator::validateNonNegativeInt($offset, 'offset');

    # Remove pagination because it does not supported with the offset
    $this->parameters->remove(QueryParameterEnum::PAGINATE);

    $this->parameters->set(QueryParameterEnum::OFFSET, $offset);
    return $this;
  }

  /**
   * Configure page-based pagination (`page` and `per_page`).
   *
   * @param QueryPaginate $paginate The pagination settings.
   * @return self
   * @throws QueryProcessingException If the pagination values are invalid.
   */
  public function paginate(QueryPaginate $paginate): self
  {
    TypesenseQueryValidator::validatePagination($paginate);

    # Remove limit and offset because it does not supported with pagination.
    $this->parameters->remove(QueryParameterEnum::LIMIT);
    $this->parameters->remove(QueryParameterEnum::OFFSET);

    $this->parameters->set(QueryParameterEnum::PAGINATE, $paginate);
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
    return $this->mergeFieldList(QueryParameterEnum::QUERY_BY, $field);
  }

  /**
   * Set the relative weight of each `query_by` field (`query_by_weights`).
   *
   * @param array<int, int>|string $weights One weight per query_by field (0-127), or a comma-separated string.
   * @return self
   * @throws QueryProcessingException If a weight is invalid or does not match the query_by fields.
   */
  public function queryByWeights(array|string $weights): self
  {
    $items = is_string($weights) ? explode(',', $weights) : $weights;

    $queryBy = $this->parameters->get(QueryParameterEnum::QUERY_BY);
    TypesenseQueryValidator::validateQueryByWeights($items, is_array($queryBy) ? $queryBy : null);

    $this->parameters->set(
      QueryParameterEnum::QUERY_BY_WEIGHTS,
      array_map(static fn (mixed $weight): int => (int) trim((string) $weight), $items)
    );

    return $this;
  }

  /**
   * Add fields to exclude from each hit (`exclude_fields`).
   *
   * @param array<int, string>|string $field A single field name or an ordered list of field names.
   * @return self
   */
  public function excludeFields(array|string $field): self
  {
    return $this->mergeFieldList(QueryParameterEnum::EXCLUDE_FIELDS, $field);
  }

  /**
   * Add fields to highlight with snippets (`highlight_fields`).
   *
   * @param array<int, string>|string $field A single field name or an ordered list of field names.
   * @return self
   * @example
   *   $query->highlightFields('title') => ['highlight_fields' => 'title']
   *   Restricts highlight markup to `title` (merged, deduplicated) instead of every searched field.
   */
  public function highlightFields(array|string $field): self
  {
    return $this->mergeFieldList(QueryParameterEnum::HIGHLIGHT_FIELDS, $field);
  }

  /**
   * Add fields to highlight fully, without snippetting (`highlight_full_fields`).
   *
   * @param array<int, string>|string $field A single field name or an ordered list of field names.
   * @return self
   * @example
   *   $query->highlightFullFields(['title', 'description']) => ['highlight_full_fields' => 'title,description']
   *   Highlights `title` and `description` in full instead of returning only a snippet around the match.
   */
  public function highlightFullFields(array|string $field): self
  {
    return $this->mergeFieldList(QueryParameterEnum::HIGHLIGHT_FULL_FIELDS, $field);
  }

  /**
   * Set the number of tokens surrounding the highlighted text (`highlight_affix_num_tokens`).
   *
   * @param int $tokens Number of tokens on each side.
   * @return self
   * @throws QueryProcessingException If the value is negative.
   * @example
   *   $query->highlightAffixNumTokens(8) => ['highlight_affix_num_tokens' => 8]
   *   Widens each snippet to 8 tokens of context around the match; larger values read better but return more text.
   */
  public function highlightAffixNumTokens(int $tokens): self
  {
    TypesenseQueryValidator::validateNonNegativeInt($tokens, 'highlight_affix_num_tokens');

    $this->parameters->set(QueryParameterEnum::HIGHLIGHT_AFFIX_NUM_TOKENS, $tokens);

    return $this;
  }

  /**
   * Set the start tag used around highlighted text (`highlight_start_tag`).
   *
   * @param string $tag The opening tag.
   * @return self
   * @throws QueryProcessingException If the tag is empty.
   * @example
   *   $query->highlightStartTag('<mark>') => ['highlight_start_tag' => '<mark>']
   *   Opens every highlighted fragment with `<mark>` in the `highlight` response.
   */
  public function highlightStartTag(string $tag): self
  {
    TypesenseQueryValidator::validateNonEmptyString($tag, 'highlight_start_tag');

    $this->parameters->set(QueryParameterEnum::HIGHLIGHT_START_TAG, $tag);

    return $this;
  }

  /**
   * Set the end tag used around highlighted text (`highlight_end_tag`).
   *
   * @param string $tag The closing tag.
   * @return self
   * @throws QueryProcessingException If the tag is empty.
   * @example
   *   $query->highlightEndTag('</mark>') => ['highlight_end_tag' => '</mark>']
   *   Closes every highlighted fragment with `</mark>` in the `highlight` response.
   */
  public function highlightEndTag(string $tag): self
  {
    TypesenseQueryValidator::validateNonEmptyString($tag, 'highlight_end_tag');

    $this->parameters->set(QueryParameterEnum::HIGHLIGHT_END_TAG, $tag);

    return $this;
  }

  /**
   * Set the length under which a field is highlighted fully (`snippet_threshold`).
   *
   * @param int $threshold Maximum length for full highlighting.
   * @return self
   * @throws QueryProcessingException If the value is negative.
   * @example
   *   $query->snippetThreshold(30) => ['snippet_threshold' => 30]
   *   Fields of 30 characters or fewer are highlighted in full instead of being cut to a snippet.
   */
  public function snippetThreshold(int $threshold): self
  {
    TypesenseQueryValidator::validateNonNegativeInt($threshold, 'snippet_threshold');

    $this->parameters->set(QueryParameterEnum::SNIPPET_THRESHOLD, $threshold);

    return $this;
  }

  /**
   * Toggle the legacy highlight structure (`enable_highlight_v1`).
   *
   * @param bool $enable Whether legacy highlights are returned.
   * @return self
   * @example
   *   $query->enableHighlightV1() => ['enable_highlight_v1' => true]
   *   Adds the legacy `highlights` array to each hit; pass false to return only the structured highlight.
   */
  public function enableHighlightV1(bool $enable = true): self
  {
    $this->parameters->set(QueryParameterEnum::ENABLE_HIGHLIGHT_V1, $enable);

    return $this;
  }

  /**
   * Add fields to group hits by (`group_by`).
   *
   * Fields must be faceted in the collection schema.
   *
   * @param array<int, string>|string $field A single field name or an ordered list of field names.
   * @return self
   */
  public function groupBy(array|string $field): self
  {
    return $this->mergeFieldList(QueryParameterEnum::GROUP_BY, $field);
  }

  /**
   * Set how many hits are returned per group (`group_limit`).
   *
   * @param int $limit Maximum hits per group.
   * @return self
   * @throws QueryProcessingException If the value is less than 1.
   * @example
   *   $query->groupLimit(3) => ['group_limit' => 3]
   *   Returns at most 3 hits per group when `group_by` is set; the rest are dropped from the result.
   */
  public function groupLimit(int $limit = 3): self
  {
    TypesenseQueryValidator::validatePositiveInt($limit, 'group_limit');

    $this->parameters->set(QueryParameterEnum::GROUP_LIMIT, $limit);

    return $this;
  }

  /**
   * Toggle grouping of documents whose group field is null (`group_missing_values`).
   *
   * @param bool $missingValues Whether null group values share one group.
   * @return self
   * @example
   *   $query->groupMissingValues(true) => ['group_missing_values' => true]
   *   Documents whose group field is null are collected into one group instead of being excluded from grouped results.
   */
  public function groupMissingValues(bool $missingValues = true): self
  {
    $this->parameters->set(QueryParameterEnum::GROUP_MISSING_VALUES, $missingValues);

    return $this;
  }

  /**
   * Set how many candidates grouped searches evaluate (`group_max_candidates`).
   *
   * @param int $candidates Maximum number of candidates.
   * @return self
   * @throws QueryProcessingException If the value is less than 1.
   * @example
   *   $query->groupMaxCandidates(3) => ['group_max_candidates' => 3]
   *   Evaluates 3 candidate hits before picking the best per group; higher values improve grouped accuracy at extra cost.
   */
  public function groupMaxCandidates(int $candidates): self
  {
    TypesenseQueryValidator::validatePositiveInt($candidates, 'group_max_candidates');

    $this->parameters->set(QueryParameterEnum::GROUP_MAX_CANDIDATES, $candidates);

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

  /**
   * Merge one or more field names into a list parameter, preserving order and uniqueness.
   *
   * @param QueryParameterEnum $key The list parameter key.
   * @param array<int, string>|string $field A single field name or an ordered list of field names.
   * @return self
   */
  private function mergeFieldList(QueryParameterEnum $key, array|string $field): self
  {
    $existingFields = $this->parameters->get($key, []);
    $incoming = is_array($field) ? $field : [$field];

    $this->parameters->set(
      $key,
      array_values(array_unique([...$existingFields, ...$incoming]))
    );

    return $this;
  }

}
