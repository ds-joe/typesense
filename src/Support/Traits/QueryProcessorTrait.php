<?php

namespace Yb\Typesense\Support\Traits;

use Yb\Typesense\Data\Query\QueryFilter;
use Yb\Typesense\Data\Query\QueryInclude;
use Yb\Typesense\Data\Query\QueryPaginate;
use Yb\Typesense\Data\Query\QuerySearch;
use Yb\Typesense\Data\Query\QuerySort;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;
use Yb\Typesense\Enums\Query\QueryParameterEnum;
use Yb\Typesense\Enums\Query\QuerySearchTypeEnum;
use Yb\Typesense\Exceptions\Query\QueryProcessingException;

/**
 * Renders stored query parameters into Typesense's flat search parameter format.
 *
 * Every method is private: the trait is an implementation detail of the
 * transformer that composes it, never part of its public API.
 */
trait QueryProcessorTrait
{
  /**
   * Render the main search term and its prefix mode.
   *
   * A wildcard term (`*` or an empty string) is normalized to `*` and emits no
   * `prefix`, since prefix matching is meaningless for a match-all browse.
   * Otherwise `prefix` is `true` for typeahead (`DEFAULT`) matching and `false`
   * for whole-token (`EXACT`) matching.
   *
   * @param mixed $search The stored QuerySearch instance.
   * @return array<string, mixed> The rendered `q` and optional `prefix` keys.
   * @throws QueryProcessingException If `$search` is not a QuerySearch instance.
   * @example
   *   processSearch(new QuerySearch('john'));
   *   // ['q' => 'john', 'prefix' => true]
   */
  private function processSearch(mixed $search): array
  {
    if (! $search instanceof QuerySearch) {
      throw new QueryProcessingException('`q` must be a QuerySearch instance.');
    }

    if ($search->isWildcard()) {
      return [QueryParameterEnum::QUERY->value => '*'];
    }

    return [
      QueryParameterEnum::QUERY->value => $search->getTerm(),
      QueryParameterEnum::PREFIX->value => $search->getType() === QuerySearchTypeEnum::DEFAULT,
    ];
  }

  /**
   * Render the `query_by` field list as a comma-separated string.
   *
   * Field order is priority order: Typesense ranks matches from earlier fields
   * higher. Each name is trimmed, and blank or non-string entries are rejected
   * instead of being silently sent to the engine.
   *
   * @param mixed $fields The stored field list.
   * @return string The comma-separated field names.
   * @throws QueryProcessingException If `$fields` is not a non-empty array or contains a non-string field.
   * @example
   *   processQueryBy(['title', 'description']);
   *   // "title,description"
   */
  private function processQueryBy(mixed $fields): string
  {
    if (! is_array($fields) || $fields === []) {
      throw new QueryProcessingException('`query_by` must be a non-empty array of field names.');
    }

    return implode(',', array_map(static function (mixed $field): string {
      if (! is_string($field) || trim($field) === '') {
        throw new QueryProcessingException('`query_by` fields must be non-empty strings.');
      }

      return trim($field);
    }, array_values($fields)));
  }

  /**
   * Render the stacked filters into one `filter_by` expression.
   *
   * The first fragment is emitted bare; every later fragment is prefixed with
   * the logical operator stored on that filter (`&&` or `||`), preserving the
   * order the filters were added in.
   *
   * @param mixed $filters The stored QueryFilter list.
   * @return string The composed Typesense filter expression.
   * @throws QueryProcessingException If `$filters` is not a non-empty array of QueryFilter instances.
   * @example
   *   processFilters([
   *     new QueryFilter('price', [10, 50], QueryFilterTypeEnum::RANGE),
   *     new QueryFilter('category', 'hats', QueryFilterTypeEnum::EXACT, QueryFilterConditionEnum::OR),
   *   ]);
   *   // "price:[10..50] || category:=hats"
   */
  private function processFilters(mixed $filters): string
  {
    if (! is_array($filters) || $filters === []) {
      throw new QueryProcessingException('`filter_by` must be a non-empty array of QueryFilter instances.');
    }

    $expression = '';

    foreach (array_values($filters) as $index => $filter) {
      if (! $filter instanceof QueryFilter) {
        throw new QueryProcessingException('`filter_by` entries must be QueryFilter instances.');
      }

      $fragment = $this->processFilter($filter);

      $expression .= $index === 0
        ? $fragment
        : ' ' . $filter->getCondition()->toQueryString() . ' ' . $fragment;
    }

    return $expression;
  }

  /**
   * Render one filter fragment according to its filter type.
   *
   * Dispatches on {@see QueryFilterTypeEnum}: default (`field:term`), exact
   * (`field:=term`), range (`field:[from..to]`) or in (`field:[a,b,c]`).
   *
   * @param QueryFilter $filter The filter to render.
   * @return string The rendered fragment.
   * @throws QueryProcessingException If the filter value cannot be rendered.
   * @example
   *   processFilter(new QueryFilter('price', [10, 50], QueryFilterTypeEnum::RANGE));
   *   // "price:[10..50]"
   */
  private function processFilter(QueryFilter $filter): string
  {
    $field = $filter->getField();
    $value = $filter->getValue();

    return match ($filter->getType()) {
      QueryFilterTypeEnum::DEFAULT => sprintf('%s:%s', $field, $this->processDefaultValue($value)),
      QueryFilterTypeEnum::EXACT => sprintf('%s:=%s', $field, $this->processScalarOrList($value)),
      QueryFilterTypeEnum::RANGE => sprintf('%s:[%s]', $field, $this->processRange($value)),
      QueryFilterTypeEnum::IN => sprintf('%s:[%s]', $field, $this->processList($value)),
    };
  }

  /**
   * Render a default (`field:term`) filter value, prefixing strings.
   *
   * Strings get a trailing `*` so Typesense treats them as prefix matches;
   * numbers, floats and booleans are rendered as-is because the prefix
   * operator does not apply to them.
   *
   * @param mixed $value The filter value.
   * @return string The rendered value.
   * @throws QueryProcessingException If the value is an array that cannot be rendered as a list.
   * @example
   *   processDefaultValue('jo');  // "jo*"
   *   processDefaultValue(100);   // "100"
   */
  private function processDefaultValue(mixed $value): string
  {
    if (is_array($value)) {
      return $this->processList($value);
    }

    $rendered = $this->processScalar($value);

    return is_string($value) ? $rendered . '*' : $rendered;
  }

  /**
   * Render a scalar, or an array as a comma-separated list.
   *
   * Used by filter types that accept a single value or a set of values without
   * changing the surrounding syntax.
   *
   * @param mixed $value The filter value.
   * @return string The rendered value.
   * @throws QueryProcessingException If the value is neither a scalar nor a non-empty list.
   * @example
   *   processScalarOrList('active');    // "active"
   *   processScalarOrList(['a', 'b']);  // "a,b"
   */
  private function processScalarOrList(mixed $value): string
  {
    return is_array($value) ? $this->processList($value) : $this->processScalar($value);
  }

  /**
   * Render a non-empty list of scalars as comma-separated values.
   *
   * @param mixed $value The list to render.
   * @return string The comma-separated values.
   * @throws QueryProcessingException If `$value` is not a non-empty array or contains a non-scalar entry.
   * @example
   *   processList([1, 2, 3]);  // "1,2,3"
   */
  private function processList(mixed $value): string
  {
    if (! is_array($value) || $value === []) {
      throw new QueryProcessingException('A list filter value must be a non-empty array.');
    }

    return implode(',', array_map($this->processScalar(...), array_values($value)));
  }

  /**
   * Render a two-entry range as `from..to`.
   *
   * @param mixed $value The range to render.
   * @return string The rendered range.
   * @throws QueryProcessingException If `$value` is not an array with exactly two entries.
   * @example
   *   processRange([10, 50]);  // "10..50"
   */
  private function processRange(mixed $value): string
  {
    if (! is_array($value) || count($value) !== 2) {
      throw new QueryProcessingException('A range filter value must be an array with exactly two entries.');
    }

    [$from, $to] = array_values($value);

    return sprintf('%s..%s', $this->processScalar($from), $this->processScalar($to));
  }

  /**
   * Render one scalar filter value.
   *
   * Booleans become Typesense's literal `true`/`false`; strings, integers and
   * floats are cast to their string form.
   *
   * @param mixed $value The value to render.
   * @return string The rendered scalar.
   * @throws QueryProcessingException If `$value` is not a scalar.
   * @example
   *   processScalar(true);  // "true"
   *   processScalar(10);    // "10"
   */
  private function processScalar(mixed $value): string
  {
    return match (true) {
      is_bool($value) => $value ? 'true' : 'false',
      is_string($value) => $value,
      is_int($value), is_float($value) => (string) $value,
      default => throw new QueryProcessingException(sprintf(
        'Filter values must be scalar, %s given.',
        get_debug_type($value),
      )),
    };
  }

  /**
   * Render the `sort_by` rules as a comma-separated string.
   *
   * The order of the rules is the tie-breaking priority Typesense applies.
   *
   * @param mixed $sorts The stored QuerySort list.
   * @return string The comma-separated `field:direction` rules.
   * @throws QueryProcessingException If `$sorts` is not a non-empty array of QuerySort instances.
   * @example
   *   processSorts([new QuerySort('created_at', QuerySortTypeEnum::DESC), new QuerySort('name')]);
   *   // "created_at:desc,name:asc"
   */
  private function processSorts(mixed $sorts): string
  {
    if (! is_array($sorts) || $sorts === []) {
      throw new QueryProcessingException('`sort_by` must be a non-empty array of QuerySort instances.');
    }

    return implode(',', array_map(static function (mixed $sort): string {
      if (! $sort instanceof QuerySort) {
        throw new QueryProcessingException('`sort_by` entries must be QuerySort instances.');
      }

      return sprintf('%s:%s', $sort->getField(), $sort->getType()->toQueryString());
    }, array_values($sorts)));
  }

  /**
   * Render the `include_fields` entries as a comma-separated string.
   *
   * A strategy on a joined selector is merged inside its parentheses, matching
   * Typesense's `$countries(name, strategy:merge)` syntax; selectors without
   * parentheses get the strategy appended as a suffix.
   *
   * @param mixed $includes The stored QueryInclude list.
   * @return string The comma-separated include fields.
   * @throws QueryProcessingException If `$includes` is not a non-empty array of QueryInclude instances.
   * @example
   *   processIncludes([new QueryInclude('title'), new QueryInclude('$countries(name)', QueryIncludeStrategyEnum::MERGE)]);
   *   // "title,$countries(name, strategy:merge)"
   */
  private function processIncludes(mixed $includes): string
  {
    if (! is_array($includes) || $includes === []) {
      throw new QueryProcessingException('`include_fields` must be a non-empty array of QueryInclude instances.');
    }

    return implode(',', array_map(static function (mixed $include): string {
      if (! $include instanceof QueryInclude) {
        throw new QueryProcessingException('`include_fields` entries must be QueryInclude instances.');
      }

      $field = $include->getField();
      $strategy = $include->getStrategy();

      if ($strategy === null) {
        return $field;
      }

      # A joined selector already ends with ")", so the strategy is merged inside it.
      return str_ends_with($field, ')')
        ? sprintf('%s, %s)', substr($field, 0, -1), $strategy->toQueryString())
        : sprintf('%s(%s)', $field, $strategy->toQueryString());
    }, array_values($includes)));
  }

  /**
   * Expand pagination into its `page` and `per_page` keys.
   *
   * Typesense does not accept page-based pagination together with
   * `limit`/`offset`; {@see \Yb\Typesense\Data\Query\Query} already removes the
   * conflicting parameters when either style is selected.
   *
   * @param mixed $paginate The stored QueryPaginate instance.
   * @return array{page: int, per_page: int}
   * @throws QueryProcessingException If `$paginate` is not a QueryPaginate instance.
   * @example
   *   processPagination(new QueryPaginate(15, 2));
   *   // ['page' => 2, 'per_page' => 15]
   */
  private function processPagination(mixed $paginate): array
  {
    if (! $paginate instanceof QueryPaginate) {
      throw new QueryProcessingException('`paginate` must be a QueryPaginate instance.');
    }

    return $paginate->toArray();
  }
}
