<?php

namespace Yb\Typesense\Transformers;

use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Data\Query\QueryFilter;
use Yb\Typesense\Data\Query\QueryInclude;
use Yb\Typesense\Data\Query\QueryPaginate;
use Yb\Typesense\Data\Query\QueryParameter;
use Yb\Typesense\Data\Query\QuerySearch;
use Yb\Typesense\Data\Query\QuerySort;
use Yb\Typesense\Enums\Query\QueryFilterConditionEnum;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;
use Yb\Typesense\Enums\Query\QueryParameterEnum;
use Yb\Typesense\Enums\Query\QuerySearchTypeEnum;
use Yb\Typesense\Exceptions\Query\QueryProcessingException;
use Yb\Typesense\Validators\TypesenseQueryValidator;

/**
 * Renders the fluent {@see Query} builder into the flat search parameter
 * array expected by the Typesense search endpoint.
 *
 * Validation is delegated to {@see TypesenseQueryValidator}; this class only
 * formats already-validated values.
 */
class TypesenseQueryTransformer
{
  /**
   * Render a query into Typesense search parameters.
   *
   * Defaults `q` to `*` so filter-only or sort-only queries stay valid, and
   * expands pagination into its `page` and `per_page` keys. Every stored
   * parameter is validated before it is rendered.
   *
   * @param Query $query The query to render.
   * @return array<string, mixed> The Typesense search parameters.
   * @throws QueryProcessingException If a stored parameter is invalid.
   */
  public function toSearchParams(Query $query): array
  {
    $parameters = $query->getParameters();

    # Start with a match-all term so filter-only or sort-only queries stay valid.
    $params = [QueryParameterEnum::QUERY->value => '*'];

    if ($parameters->has(QueryParameterEnum::QUERY)) {
      $search = $parameters->get(QueryParameterEnum::QUERY);
      # Validate the stored term, then render it with its prefix mode.
      TypesenseQueryValidator::validateSearch($search);

      /** @var QuerySearch $search */
      $params = $this->toSearchExpression($search);
    }

    if ($parameters->has(QueryParameterEnum::QUERY_BY)) {
      $queryBy = $parameters->get(QueryParameterEnum::QUERY_BY);
      # Validate the field list, then render it as a comma-separated string.
      TypesenseQueryValidator::validateQueryBy($queryBy);

      /** @var array<int, string> $queryBy */
      $params[QueryParameterEnum::QUERY_BY->value] = implode(',', array_map(
        static fn (string $field): string => trim($field),
        $queryBy
      ));
    }

    if ($parameters->has(QueryParameterEnum::QUERY_BY_WEIGHTS)) {
      $weights = $parameters->get(QueryParameterEnum::QUERY_BY_WEIGHTS);
      $queryBy = $parameters->get(QueryParameterEnum::QUERY_BY);
      # Weights are 0-127 and must line up with the query_by fields one-to-one.
      TypesenseQueryValidator::validateQueryByWeights($weights, is_array($queryBy) ? $queryBy : null);

      /** @var array<int, int> $weights */
      $params[QueryParameterEnum::QUERY_BY_WEIGHTS->value] = implode(',', $weights);
    }

    # A non-wildcard term cannot run without fields to match against.
    TypesenseQueryValidator::validateQueryByRequired(
      $params[QueryParameterEnum::QUERY->value],
      $params[QueryParameterEnum::QUERY_BY->value] ?? null
    );

    if ($parameters->has(QueryParameterEnum::FILTER_BY)) {
      $filters = $parameters->get(QueryParameterEnum::FILTER_BY);
      # Validate the filters, then compose them into one expression.
      TypesenseQueryValidator::validateFilters($filters);

      /** @var array<int, QueryFilter> $filters */
      $params[QueryParameterEnum::FILTER_BY->value] = $this->toFilterExpression($filters);
    }

    if ($parameters->has(QueryParameterEnum::SORT_BY)) {
      $sorts = $parameters->get(QueryParameterEnum::SORT_BY);
      # Validate the sort rules, then render them in priority order.
      TypesenseQueryValidator::validateSorts($sorts);

      /** @var array<int, QuerySort> $sorts */
      $params[QueryParameterEnum::SORT_BY->value] = $this->toSortExpression($sorts);
    }

    if ($parameters->has(QueryParameterEnum::INCLUDE_FIELDS)) {
      $includes = $parameters->get(QueryParameterEnum::INCLUDE_FIELDS);
      # Validate the include entries, then render them with their strategies.
      TypesenseQueryValidator::validateIncludes($includes);

      /** @var array<int, QueryInclude> $includes */
      $params[QueryParameterEnum::INCLUDE_FIELDS->value] = $this->toIncludeExpression($includes);
    }

    # Field projection and highlighting.
    $this->renderFieldList($parameters, QueryParameterEnum::EXCLUDE_FIELDS, $params);
    $this->renderFieldList($parameters, QueryParameterEnum::HIGHLIGHT_FIELDS, $params);
    $this->renderFieldList($parameters, QueryParameterEnum::HIGHLIGHT_FULL_FIELDS, $params);
    $this->renderInt($parameters, QueryParameterEnum::HIGHLIGHT_AFFIX_NUM_TOKENS, $params);
    $this->renderString($parameters, QueryParameterEnum::HIGHLIGHT_START_TAG, $params);
    $this->renderString($parameters, QueryParameterEnum::HIGHLIGHT_END_TAG, $params);
    $this->renderInt($parameters, QueryParameterEnum::SNIPPET_THRESHOLD, $params);
    $this->renderBool($parameters, QueryParameterEnum::ENABLE_HIGHLIGHT_V1, $params);

    # Grouping.
    $this->renderFieldList($parameters, QueryParameterEnum::GROUP_BY, $params);
    $this->renderInt($parameters, QueryParameterEnum::GROUP_LIMIT, $params, true);
    $this->renderBool($parameters, QueryParameterEnum::GROUP_MISSING_VALUES, $params);
    $this->renderInt($parameters, QueryParameterEnum::GROUP_MAX_CANDIDATES, $params, true);

    if ($parameters->has(QueryParameterEnum::PAGINATE)) {
      $paginate = $parameters->get(QueryParameterEnum::PAGINATE);
      # Validate pagination, then expand it into page and per_page.
      TypesenseQueryValidator::validatePagination($paginate);

      /** @var QueryPaginate $paginate */
      $params = array_merge($params, $paginate->toArray());
    }

    if ($parameters->has(QueryParameterEnum::OFFSET)) {
      # Offset-based pagination: number of hits to skip.
      $params[QueryParameterEnum::OFFSET->value] = (int) $parameters->get(QueryParameterEnum::OFFSET);
    }

    if ($parameters->has(QueryParameterEnum::LIMIT)) {
      # Offset-based pagination: maximum number of hits to return.
      $params[QueryParameterEnum::LIMIT->value] = (int) $parameters->get(QueryParameterEnum::LIMIT);
    }

    return $params;
  }

  /**
   * Render several queries into the `searches` payload of a multi-search.
   *
   * Each query keeps its own collection, and every rendered parameter set goes
   * through the same validation as a single search.
   *
   * @param array<int, Query> $queries One query per search request.
   * @return array<int, array<string, mixed>> The rendered search payloads.
   * @throws QueryProcessingException If the query list or a query parameter is invalid.
   */
  public function toMultiSearchParams(array $queries): array
  {
    TypesenseQueryValidator::validateQueries($queries);

    return array_map(
      fn (Query $query): array => [
        'collection' => $query->getCollectionName(),
        ...$this->toSearchParams($query),
      ],
      $queries
    );
  }

  /**
   * Render the validated search term and its prefix mode.
   *
   * A wildcard term is normalized to `*` and emits no `prefix`, since prefix
   * matching is meaningless for a match-all browse. A per-field mode list is
   * rendered as a comma-separated `true,false,...` string.
   *
   * @param QuerySearch $search The validated search term.
   * @return array<string, mixed> The rendered `q` and optional `prefix` keys.
   */
  public function toSearchExpression(QuerySearch $search): array
  {
    if ($search->isWildcard()) {
      return [QueryParameterEnum::QUERY->value => '*'];
    }

    $type = $search->getType();

    # Map each matching mode to Typesense's prefix flag.
    $prefix = is_array($type)
      ? implode(',', array_map(
        static fn (QuerySearchTypeEnum $mode): string => $mode === QuerySearchTypeEnum::DEFAULT ? 'true' : 'false',
        $type
      ))
      : $type === QuerySearchTypeEnum::DEFAULT;

    return [
      QueryParameterEnum::QUERY->value => $search->getTerm(),
      QueryParameterEnum::PREFIX->value => $prefix,
    ];
  }

  /**
   * Render a filter input into one Typesense `filter_by` expression.
   *
   * Accepts a raw expression string, a single {@see QueryFilter} or a list of
   * QueryFilter instances. Raw strings are validated and trimmed; filter lists
   * are validated per entry and composed. `AND` binds tighter than `OR`: each
   * run of AND-joined fragments becomes a group, groups are joined with OR,
   * and multi-fragment groups are parenthesized so the precedence is explicit.
   *
   * @param string|QueryFilter|array<int, QueryFilter> $filter The filter input.
   * @return string The composed Typesense filter expression.
   * @throws QueryProcessingException If the expression is blank or a filter value is invalid.
   */
  public function toFilterExpression(string|QueryFilter|array $filter): string
  {
    # A raw expression is validated and passed through unchanged.
    if (is_string($filter)) {
      TypesenseQueryValidator::validateFilterExpression($filter);

      return trim($filter);
    }

    # Normalize a single filter into a one-entry list.
    $filters = $filter instanceof QueryFilter ? [$filter] : $filter;

    # Validate the list shape before rendering it.
    TypesenseQueryValidator::validateFilters($filters);

    $groups = [];
    $current = [];

    foreach ($filters as $index => $queryFilter) {
      # Validate the value against the filter type.
      TypesenseQueryValidator::validateFilterValue($queryFilter);

      $fragment = $this->renderFilter($queryFilter);

      # The first filter's condition has nothing to combine with, so it is ignored.
      if ($index === 0 || $queryFilter->getCondition() === QueryFilterConditionEnum::AND) {
        $current[] = $fragment;

        continue;
      }

      # An OR starts a new AND group.
      $groups[] = $current;
      $current = [$fragment];
    }

    $groups[] = $current;

    $rendered = array_map(
      static fn (array $group): string => implode(' && ', $group),
      $groups
    );

    # Parenthesize each AND group when there is more than one OR group.
    if (count($rendered) > 1) {
      $rendered = array_map(
        static fn (string $group): string => str_contains($group, ' && ')
          ? '(' . $group . ')'
          : $group,
        $rendered
      );
    }

    return implode(' || ', $rendered);
  }

  /**
   * Render one validated filter into a Typesense fragment.
   *
   * @param QueryFilter $filter The validated filter.
   * @return string The rendered fragment.
   */
  private function renderFilter(QueryFilter $filter): string
  {
    $field = $filter->getField();
    $value = $filter->getValue();
    $values = is_array($value) ? array_values($value) : $value;

    return match ($filter->getType()) {
      # Default match: prefix string terms with `*`, other scalars stay plain, lists are bracketed.
      QueryFilterTypeEnum::DEFAULT => sprintf(
        '%s:%s',
        $field,
        is_array($values) ? $this->renderFilterList($values) : $this->renderFilterScalar($values, true)
      ),
      # Exact match: `field:=value`; lists are bracketed.
      QueryFilterTypeEnum::EXACT => sprintf(
        '%s:=%s',
        $field,
        is_array($values) ? $this->renderFilterList($values) : $this->renderFilterScalar($values)
      ),
      # Range: the two bounds rendered as `field:[from..to]`.
      QueryFilterTypeEnum::RANGE => sprintf(
        '%s:[%s..%s]',
        $field,
        $this->renderFilterScalar($values[0]),
        $this->renderFilterScalar($values[1])
      ),
      # In: the validated non-empty list rendered as `field:[a,b,c]`.
      QueryFilterTypeEnum::IN => sprintf('%s:[%s]', $field, $this->renderFilterList($values)),
      # Not equal: `field:!=value`, or a bracketed list.
      QueryFilterTypeEnum::NOT_EQUAL => sprintf(
        '%s:!=%s',
        $field,
        is_array($values) ? $this->renderFilterList($values) : $this->renderFilterScalar($values)
      ),
      # Negated word: `field:!value`.
      QueryFilterTypeEnum::NOT => $field . ':!' . $this->renderFilterScalar($values),
      # Numeric comparisons: `field:>value`, `field:>=value`, `field:<value`, `field:<=value`.
      QueryFilterTypeEnum::GREATER_THAN,
      QueryFilterTypeEnum::GREATER_THAN_OR_EQUAL,
      QueryFilterTypeEnum::LESS_THAN,
      QueryFilterTypeEnum::LESS_THAN_OR_EQUAL => $field
        . $filter->getType()->operator()
        . $this->renderFilterScalar($values),
    };
  }

  /**
   * Render one scalar filter value, escaping string literals when needed.
   *
   * @param mixed $value The scalar value.
   * @param bool $prefix Whether to append the prefix wildcard to string values.
   * @return string
   */
  private function renderFilterScalar(mixed $value, bool $prefix = false): string
  {
    # Booleans map to Typesense's literal true/false.
    if (is_bool($value)) {
      return $value ? 'true' : 'false';
    }

    # Numbers keep their plain form.
    if (is_int($value) || is_float($value)) {
      return (string) $value;
    }

    $literal = $this->escapeFilterLiteral((string) $value);

    return $prefix ? $literal . '*' : $literal;
  }

  /**
   * Render a validated list as a bracketed, comma-separated Typesense list.
   *
   * @param array<int, mixed> $values The list values.
   * @return string
   */
  private function renderFilterList(array $values): string
  {
    return '[' . implode(',', array_map(
      fn (mixed $value): string => $this->renderFilterScalar($value),
      $values
    )) . ']';
  }

  /**
   * Escape a string literal for a `filter_by` expression.
   *
   * Values made only of safe characters are returned verbatim. Everything else
   * is wrapped in backticks - the Typesense string-literal syntax - so commas,
   * spaces and logical operators inside a value cannot change the meaning of
   * the expression. A backtick cannot be escaped inside a literal, and control
   * characters have no place in a filter, so both are rejected instead of
   * being allowed to break out of the value.
   *
   * @param string $value The raw value.
   * @return string The escaped literal.
   * @throws QueryProcessingException If the value is empty or contains a backtick or control character.
   */
  private function escapeFilterLiteral(string $value): string
  {
    if ($value === '') {
      throw new QueryProcessingException('Filter values must not be empty.');
    }

    if (str_contains($value, '`') || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
      throw new QueryProcessingException('Filter values must not contain backticks or control characters.');
    }

    # Safe tokens need no quoting.
    if (preg_match('/^[A-Za-z0-9_.@+\-]+$/', $value) === 1) {
      return $value;
    }

    return '`' . $value . '`';
  }

  /**
   * Render a list-of-fields parameter as a comma-separated string.
   *
   * @param QueryParameter $parameters The parameter bag.
   * @param QueryParameterEnum $key The parameter key.
   * @param array<string, mixed> $params The rendered params, by reference.
   * @return void
   * @throws QueryProcessingException If the stored value is not a non-empty field list.
   */
  private function renderFieldList(QueryParameter $parameters, QueryParameterEnum $key, array &$params): void
  {
    if (! $parameters->has($key)) {
      return;
    }

    $fields = $parameters->get($key);
    TypesenseQueryValidator::validateFieldList($fields, $key->value);

    /** @var array<int, string> $fields */
    $params[$key->value] = implode(',', array_map(
      static fn (string $field): string => trim($field),
      $fields
    ));
  }

  /**
   * Render an integer parameter after validating it.
   *
   * @param QueryParameter $parameters The parameter bag.
   * @param QueryParameterEnum $key The parameter key.
   * @param array<string, mixed> $params The rendered params, by reference.
   * @param bool $positive Whether the value must be >= 1 instead of >= 0.
   * @return void
   * @throws QueryProcessingException If the stored value is not a valid integer.
   */
  private function renderInt(QueryParameter $parameters, QueryParameterEnum $key, array &$params, bool $positive = false): void
  {
    if (! $parameters->has($key)) {
      return;
    }

    $value = $parameters->get($key);

    if ($positive) {
      TypesenseQueryValidator::validatePositiveInt($value, $key->value);
    } else {
      TypesenseQueryValidator::validateNonNegativeInt($value, $key->value);
    }

    $params[$key->value] = $value;
  }

  /**
   * Render a boolean parameter after validating it.
   *
   * @param QueryParameter $parameters The parameter bag.
   * @param QueryParameterEnum $key The parameter key.
   * @param array<string, mixed> $params The rendered params, by reference.
   * @return void
   * @throws QueryProcessingException If the stored value is not a boolean.
   */
  private function renderBool(QueryParameter $parameters, QueryParameterEnum $key, array &$params): void
  {
    if (! $parameters->has($key)) {
      return;
    }

    $value = $parameters->get($key);
    TypesenseQueryValidator::validateBool($value, $key->value);

    $params[$key->value] = $value;
  }

  /**
   * Render a string parameter after validating it.
   *
   * @param QueryParameter $parameters The parameter bag.
   * @param QueryParameterEnum $key The parameter key.
   * @param array<string, mixed> $params The rendered params, by reference.
   * @return void
   * @throws QueryProcessingException If the stored value is not a non-empty string.
   */
  private function renderString(QueryParameter $parameters, QueryParameterEnum $key, array &$params): void
  {
    if (! $parameters->has($key)) {
      return;
    }

    $value = $parameters->get($key);
    TypesenseQueryValidator::validateNonEmptyString($value, $key->value);

    $params[$key->value] = $value;
  }

  /**
   * Render the validated sorts as a comma-separated string.
   *
   * Rule order is the tie-breaking priority Typesense applies.
   *
   * @param array<int, QuerySort> $sorts The validated sorts.
   * @return string The comma-separated `field:direction` rules.
   */
  public function toSortExpression(array $sorts): string
  {
    return implode(',', array_map(
      static fn (QuerySort $sort): string => sprintf('%s:%s', $sort->getField(), $sort->getType()->toQueryString()),
      $sorts
    ));
  }

  /**
   * Render the validated includes as a comma-separated string.
   *
   * A strategy on a joined selector is merged inside its parentheses to match
   * Typesense's `$countries(name, strategy:merge)` syntax.
   *
   * @param array<int, QueryInclude> $includes The validated includes.
   * @return string The comma-separated include fields.
   */
  public function toIncludeExpression(array $includes): string
  {
    return implode(',', array_map(static function (QueryInclude $include): string {
      $field = $include->getField();
      $strategy = $include->getStrategy();

      if ($strategy === null) {
        return $field;
      }

      # A joined selector already ends with ")", so the strategy is merged inside it.
      return str_ends_with($field, ')')
        ? sprintf('%s, %s)', substr($field, 0, -1), $strategy->toQueryString())
        : sprintf('%s(%s)', $field, $strategy->toQueryString());
    }, $includes));
  }
}
