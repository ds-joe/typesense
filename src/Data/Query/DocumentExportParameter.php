<?php

namespace Yb\Typesense\Data\Query;

use Yb\Typesense\Exceptions\Query\QueryProcessingException;
use Yb\Typesense\Validators\TypesenseQueryValidator;

/**
 * Parameters for exporting documents from a collection.
 *
 * Mirrors the query options the Typesense export endpoint understands: a
 * filter plus field projection. The filter may be a raw expression, one
 * {@see QueryFilter} or a list of them; filter objects are compiled by the
 * document repository before the request.
 */
class DocumentExportParameter
{
  /**
   * Filter limiting the exported documents
   *
   * @var QueryFilter|array<int, QueryFilter>|string|null
   */
  private QueryFilter|array|string|null $filterBy;

  /**
   * Fields to include in the export
   *
   * @var list<string>
   */
  private array $includeFields;

  /**
   * Fields to exclude from the export
   *
   * @var list<string>
   */
  private array $excludeFields;

  /**
   * Constructor
   *
   * @param QueryFilter|array<int, QueryFilter>|string|null $filterBy Optional filter input.
   * @param array<int, string> $includeFields Fields to include.
   * @param array<int, string> $excludeFields Fields to exclude.
   * @return void
   * @throws QueryProcessingException If the filter or a field name is invalid.
   */
  public function __construct(
    QueryFilter|array|string|null $filterBy = null,
    array $includeFields = [],
    array $excludeFields = [],
  ) {
    $this->setFilterBy($filterBy);
    $this->setIncludeFields($includeFields);
    $this->setExcludeFields($excludeFields);
  }

  /**
   * Get the filter input.
   *
   * @return QueryFilter|array<int, QueryFilter>|string|null
   */
  public function getFilterBy(): QueryFilter|array|string|null
  {
    return $this->filterBy;
  }

  /**
   * Set the filter input; an empty string clears it.
   *
   * A raw string must be a non-blank expression, a filter must have a valid
   * field name, and a list must be a non-empty list of filters.
   *
   * @param QueryFilter|array<int, QueryFilter>|string|null $filterBy
   * @return self
   * @throws QueryProcessingException If the filter input is invalid.
   */
  public function setFilterBy(QueryFilter|array|string|null $filterBy): self
  {
    if ($filterBy instanceof QueryFilter) {
      TypesenseQueryValidator::validateFilterField($filterBy->getField());
    } elseif (is_array($filterBy)) {
      TypesenseQueryValidator::validateFilters($filterBy);
    } else {
      TypesenseQueryValidator::validateFilterExpression($filterBy);
    }

    if (is_string($filterBy)) {
      $trimmed = trim($filterBy);
      $this->filterBy = $trimmed !== '' ? $trimmed : null;
    } else {
      $this->filterBy = $filterBy;
    }

    return $this;
  }

  /**
   * Get the included fields.
   *
   * @return list<string>
   */
  public function getIncludeFields(): array
  {
    return $this->includeFields;
  }

  /**
   * Set the included fields.
   *
   * @param array<int, string> $includeFields
   * @return self
   * @throws QueryProcessingException If an entry is not a non-empty string.
   */
  public function setIncludeFields(array $includeFields): self
  {
    TypesenseQueryValidator::validateFieldNames($includeFields);
    $this->includeFields = array_values($includeFields);

    return $this;
  }

  /**
   * Get the excluded fields.
   *
   * @return list<string>
   */
  public function getExcludeFields(): array
  {
    return $this->excludeFields;
  }

  /**
   * Set the excluded fields.
   *
   * @param array<int, string> $excludeFields
   * @return self
   * @throws QueryProcessingException If an entry is not a non-empty string.
   */
  public function setExcludeFields(array $excludeFields): self
  {
    TypesenseQueryValidator::validateFieldNames($excludeFields);
    $this->excludeFields = array_values($excludeFields);

    return $this;
  }

  /**
   * Render the parameters as Typesense export query options.
   *
   * Empty values are omitted. A filter object is left in place for the
   * document repository to compile into an expression.
   *
   * @return array{filter_by?: QueryFilter|array<int, QueryFilter>|string, include_fields?: string, exclude_fields?: string}
   */
  public function toArray(): array
  {
    $params = [];

    if ($this->filterBy !== null) {
      $params['filter_by'] = $this->filterBy;
    }

    if ($this->includeFields !== []) {
      $params['include_fields'] = implode(',', $this->includeFields);
    }

    if ($this->excludeFields !== []) {
      $params['exclude_fields'] = implode(',', $this->excludeFields);
    }

    return $params;
  }
}
