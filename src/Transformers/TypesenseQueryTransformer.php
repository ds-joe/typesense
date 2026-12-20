<?php

declare(strict_types=1);

namespace Yb\Typesense\Transformers;

use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Data\Query\QueryFilter;
use Yb\Typesense\Data\Query\QueryInclude;
use Yb\Typesense\Data\Query\QueryPaginate;
use Yb\Typesense\Data\Query\QuerySearch;
use Yb\Typesense\Data\Query\QuerySort;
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
   * Query validator instance
   *
   * @var ?TypesenseQueryValidator
   */
  private ?TypesenseQueryValidator $validator = null;

  /**
   * Constructor
   *
   * @param ?TypesenseQueryValidator $validator Optional query validator instance
   * @return void
   */
  public function __construct(
    ?TypesenseQueryValidator $validator = null
  ) {
    $this->validator = $validator;
  }

  /**
   * Set query validator instance
   *
   * @param TypesenseQueryValidator $validator
   * @return self
   */
  public function setValidator(TypesenseQueryValidator $validator): self
  {
    $this->validator = $validator;
    return $this;
  }

  /**
   * Get query validator instance, creating it on first access
   *
   * @return TypesenseQueryValidator
   */
  public function validator(): TypesenseQueryValidator
  {
    return $this->validator ??= new TypesenseQueryValidator();
  }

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
      $this->validator()->validateSearch($search);

      /** @var QuerySearch $search */
      $params = $this->processSearch($search);
    }

    if ($parameters->has(QueryParameterEnum::QUERY_BY)) {
      $queryBy = $parameters->get(QueryParameterEnum::QUERY_BY);
      # Validate the field list, then render it as a comma-separated string.
      $this->validator()->validateQueryBy($queryBy);

      /** @var array<int, string> $queryBy */
      $params[QueryParameterEnum::QUERY_BY->value] = implode(',', array_map(
        static fn (string $field): string => trim($field),
        $queryBy
      ));
    }

    # A non-wildcard term cannot run without fields to match against.
    $this->validator()->validateQueryByRequired(
      $params[QueryParameterEnum::QUERY->value],
      $params[QueryParameterEnum::QUERY_BY->value] ?? null
    );

    if ($parameters->has(QueryParameterEnum::FILTER_BY)) {
      $filters = $parameters->get(QueryParameterEnum::FILTER_BY);
      # Validate the filters, then compose them into one expression.
      $this->validator()->validateFilters($filters);

      /** @var array<int, QueryFilter> $filters */
      $params[QueryParameterEnum::FILTER_BY->value] = $this->processFilters($filters);
    }

    if ($parameters->has(QueryParameterEnum::SORT_BY)) {
      $sorts = $parameters->get(QueryParameterEnum::SORT_BY);
      # Validate the sort rules, then render them in priority order.
      $this->validator()->validateSorts($sorts);

      /** @var array<int, QuerySort> $sorts */
      $params[QueryParameterEnum::SORT_BY->value] = $this->processSorts($sorts);
    }

    if ($parameters->has(QueryParameterEnum::INCLUDE_FIELDS)) {
      $includes = $parameters->get(QueryParameterEnum::INCLUDE_FIELDS);
      # Validate the include entries, then render them with their strategies.
      $this->validator()->validateIncludes($includes);

      /** @var array<int, QueryInclude> $includes */
      $params[QueryParameterEnum::INCLUDE_FIELDS->value] = $this->processIncludes($includes);
    }

    if ($parameters->has(QueryParameterEnum::PAGINATE)) {
      $paginate = $parameters->get(QueryParameterEnum::PAGINATE);
      # Validate pagination, then expand it into page and per_page.
      $this->validator()->validatePagination($paginate);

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
   * Render the validated search term and its prefix mode.
   *
   * A wildcard term is normalized to `*` and emits no `prefix`, since prefix
   * matching is meaningless for a match-all browse.
   *
   * @param QuerySearch $search The validated search term.
   * @return array<string, mixed> The rendered `q` and optional `prefix` keys.
   */
  private function processSearch(QuerySearch $search): array
  {
    if ($search->isWildcard()) {
      return [QueryParameterEnum::QUERY->value => '*'];
    }

    return [
      QueryParameterEnum::QUERY->value => $search->getTerm(),
      QueryParameterEnum::PREFIX->value => $search->getType() === QuerySearchTypeEnum::DEFAULT,
    ];
  }

  /**
   * Render the validated filters into one `filter_by` expression.
   *
   * The first fragment is emitted bare; every later fragment is prefixed with
   * the logical operator stored on that filter (`&&` or `||`).
   *
   * @param array<int, QueryFilter> $filters The validated filters.
   * @return string The composed Typesense filter expression.
   * @throws QueryProcessingException If a filter value is invalid.
   */
  private function processFilters(array $filters): string
  {
    # Convert one validated value to its Typesense literal.
    $scalar = static fn (mixed $item): string => match (true) {
      # Booleans map to Typesense's literal true/false.
      is_bool($item) => $item ? 'true' : 'false',
      # Strings pass through unchanged.
      is_string($item) => $item,
      # Numbers are cast to their string form.
      default => (string) $item,
    };

    # Convert a validated list to comma-separated literals.
    $list = static fn (array $items): string => implode(',', array_map($scalar, array_values($items)));

    $expression = '';

    foreach ($filters as $index => $filter) {
      # Validate the value against the filter type.
      $this->validator()->validateFilterValue($filter);

      # Re-index list values so range bounds and lists are read positionally.
      $value = is_array($filter->getValue())
        ? array_values($filter->getValue())
        : $filter->getValue();

      $fragment = match ($filter->getType()) {
        # Default match: prefix string terms with `*`, other scalars stay plain, lists are comma-joined.
        QueryFilterTypeEnum::DEFAULT => sprintf(
          '%s:%s',
          $filter->getField(),
          is_array($value) ? $list($value) : $scalar($value) . (is_string($value) ? '*' : '')
        ),
        # Exact match: `field:=value`; lists are comma-joined.
        QueryFilterTypeEnum::EXACT => sprintf(
          '%s:=%s',
          $filter->getField(),
          is_array($value) ? $list($value) : $scalar($value)
        ),
        # Range: the two validated bounds rendered as `field:[from..to]`.
        QueryFilterTypeEnum::RANGE => sprintf(
          '%s:[%s..%s]',
          $filter->getField(),
          $scalar($value[0]),
          $scalar($value[1])
        ),
        # In: the validated non-empty list rendered as `field:[a,b,c]`.
        QueryFilterTypeEnum::IN => sprintf('%s:[%s]', $filter->getField(), $list($value)),
      };

      # Join the first fragment bare and prefix later ones with their logical condition.
      $expression .= $index === 0
        ? $fragment
        : ' ' . $filter->getCondition()->toQueryString() . ' ' . $fragment;
    }

    return $expression;
  }

  /**
   * Render the validated sorts as a comma-separated string.
   *
   * Rule order is the tie-breaking priority Typesense applies.
   *
   * @param array<int, QuerySort> $sorts The validated sorts.
   * @return string The comma-separated `field:direction` rules.
   */
  private function processSorts(array $sorts): string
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
  private function processIncludes(array $includes): string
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
