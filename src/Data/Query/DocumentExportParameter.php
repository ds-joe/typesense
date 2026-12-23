<?php

namespace Yb\Typesense\Data\Query;

use Yb\Typesense\Exceptions\Query\QueryProcessingException;
use Yb\Typesense\Validators\TypesenseQueryValidator;

/**
 * Parameters for exporting documents from a collection.
 *
 * Mirrors the query options the Typesense export endpoint understands:
 * a filter expression plus field projection.
 */
class DocumentExportParameter
{
  /**
   * Filter expression limiting the exported documents
   *
   * @var ?string
   */
  private ?string $filterBy;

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
   * @param ?string $filterBy Optional Typesense filter expression.
   * @param array<int, string> $includeFields Fields to include.
   * @param array<int, string> $excludeFields Fields to exclude.
   * @return void
   * @throws QueryProcessingException If the filter is empty or a field name is invalid.
   */
  public function __construct(
    ?string $filterBy = null,
    array $includeFields = [],
    array $excludeFields = [],
  ) {
    $this->setFilterBy($filterBy);
    $this->setIncludeFields($includeFields);
    $this->setExcludeFields($excludeFields);
  }

  /**
   * Get the filter expression.
   *
   * @return ?string
   */
  public function getFilterBy(): ?string
  {
    return $this->filterBy;
  }

  /**
   * Set the filter expression; an empty string clears it.
   *
   * @param ?string $filterBy
   * @return self
   * @throws QueryProcessingException If the expression is a whitespace-only string.
   */
  public function setFilterBy(?string $filterBy): self
  {
    TypesenseQueryValidator::validateFilterExpression($filterBy);

    $trimmed = $filterBy !== null ? trim($filterBy) : null;
    $this->filterBy = $trimmed !== '' ? $trimmed : null;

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
   * Empty values are omitted so the endpoint receives only what was set.
   *
   * @return array{filter_by?: string, include_fields?: string, exclude_fields?: string}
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
