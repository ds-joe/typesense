<?php

namespace Yb\Typesense\Transformers;

use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Enums\Query\QueryParameterEnum;
use Yb\Typesense\Exceptions\Query\QueryProcessingException;
use Yb\Typesense\Support\Traits\QueryProcessorTrait;

/**
 * Renders the fluent {@see Query} builder into the flat search parameter
 * array expected by the Typesense search endpoint.
 */
class TypesenseQueryTransformer
{
  use QueryProcessorTrait;

  /**
   * Render a query into Typesense search parameters.
   *
   * Defaults `q` to `*` so filter-only or sort-only queries stay valid, and
   * expands pagination into its `page` and `per_page` keys.
   *
   * @param Query $query The query to render.
   * @return array<string, mixed> The Typesense search parameters.
   * @throws QueryProcessingException If a stored parameter cannot be rendered.
   */
  public function toSearchParams(Query $query): array
  {
    $parameters = $query->getParameters();

    $params = [QueryParameterEnum::QUERY->value => '*'];

    if ($parameters->has(QueryParameterEnum::QUERY)) {
      $params = $this->processSearch($parameters->get(QueryParameterEnum::QUERY));
    }

    if ($parameters->has(QueryParameterEnum::QUERY_BY)) {
      $params[QueryParameterEnum::QUERY_BY->value] = $this->processQueryBy(
        $parameters->get(QueryParameterEnum::QUERY_BY)
      );
    }

    # A non-wildcard search cannot run without fields to match against.
    if ($params[QueryParameterEnum::QUERY->value] !== '*' && ! isset($params[QueryParameterEnum::QUERY_BY->value])) {
      throw new QueryProcessingException('`query_by` is required when a search term is given.');
    }

    if ($parameters->has(QueryParameterEnum::FILTER_BY)) {
      $params[QueryParameterEnum::FILTER_BY->value] = $this->processFilters(
        $parameters->get(QueryParameterEnum::FILTER_BY)
      );
    }

    if ($parameters->has(QueryParameterEnum::SORT_BY)) {
      $params[QueryParameterEnum::SORT_BY->value] = $this->processSorts(
        $parameters->get(QueryParameterEnum::SORT_BY)
      );
    }

    if ($parameters->has(QueryParameterEnum::INCLUDE_FIELDS)) {
      $params[QueryParameterEnum::INCLUDE_FIELDS->value] = $this->processIncludes(
        $parameters->get(QueryParameterEnum::INCLUDE_FIELDS)
      );
    }

    if ($parameters->has(QueryParameterEnum::PAGINATE)) {
      $params = array_merge(
        $params,
        $this->processPagination($parameters->get(QueryParameterEnum::PAGINATE))
      );
    }

    if ($parameters->has(QueryParameterEnum::OFFSET)) {
      $params[QueryParameterEnum::OFFSET->value] = (int) $parameters->get(QueryParameterEnum::OFFSET);
    }

    if ($parameters->has(QueryParameterEnum::LIMIT)) {
      $params[QueryParameterEnum::LIMIT->value] = (int) $parameters->get(QueryParameterEnum::LIMIT);
    }

    return $params;
  }
}
