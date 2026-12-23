<?php

declare(strict_types=1);

namespace Yb\Typesense\Validators;

use Yb\Typesense\Data\Query\QueryFilter;
use Yb\Typesense\Data\Query\QueryInclude;
use Yb\Typesense\Data\Query\QueryPaginate;
use Yb\Typesense\Data\Query\QuerySearch;
use Yb\Typesense\Data\Query\QuerySort;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;
use Yb\Typesense\Exceptions\Query\QueryProcessingException;

/**
 * Validates stored query parameter values before they are rendered into
 * Typesense search parameters.
 *
 * Every method only asserts: it throws {@see QueryProcessingException} on
 * invalid input and returns nothing on success.
 */
class TypesenseQueryValidator
{
  /**
   * Validate the stored search term.
   *
   * @param mixed $search The stored parameter value.
   * @return void
   * @throws QueryProcessingException If the value is not a QuerySearch instance.
   */
  public function validateSearch(mixed $search): void
  {
    if (! $search instanceof QuerySearch) {
      throw new QueryProcessingException('`q` must be a QuerySearch instance.');
    }
  }

  /**
   * Validate the `query_by` field list.
   *
   * @param mixed $fields The stored parameter value.
   * @return void
   * @throws QueryProcessingException If the value is not a non-empty array of non-empty strings.
   */
  public function validateQueryBy(mixed $fields): void
  {
    if (! is_array($fields) || $fields === []) {
      throw new QueryProcessingException('`query_by` must be a non-empty array of field names.');
    }

    foreach ($fields as $field) {
      if (! is_string($field) || trim($field) === '') {
        throw new QueryProcessingException('`query_by` fields must be non-empty strings.');
      }
    }
  }

  /**
   * Ensure a search term has fields to match against.
   *
   * @param string $query The rendered search term.
   * @param string|null $queryBy The rendered `query_by` value, if any.
   * @return void
   * @throws QueryProcessingException If a non-wildcard term has no `query_by`.
   */
  public function validateQueryByRequired(string $query, ?string $queryBy): void
  {
    if ($query !== '*' && $queryBy === null) {
      throw new QueryProcessingException('`query_by` is required when a search term is given.');
    }
  }

  /**
   * Validate the filter list.
   *
   * @param mixed $filters The stored parameter value.
   * @return void
   * @throws QueryProcessingException If the value is not a non-empty array of QueryFilter instances.
   */
  public function validateFilters(mixed $filters): void
  {
    if (! is_array($filters) || $filters === []) {
      throw new QueryProcessingException('`filter_by` must be a non-empty array of QueryFilter instances.');
    }

    foreach ($filters as $filter) {
      if (! $filter instanceof QueryFilter) {
        throw new QueryProcessingException('`filter_by` entries must be QueryFilter instances.');
      }
    }
  }

  /**
   * Validate one filter value according to its filter type.
   *
   * @param QueryFilter $filter The filter whose value is validated.
   * @return void
   * @throws QueryProcessingException If the value does not fit the filter type.
   */
  public function validateFilterValue(QueryFilter $filter): void
  {
    match ($filter->getType()) {
      QueryFilterTypeEnum::DEFAULT, QueryFilterTypeEnum::EXACT => $this->validateScalarOrList($filter->getValue()),
      QueryFilterTypeEnum::RANGE => $this->validateRange($filter->getValue()),
      QueryFilterTypeEnum::IN => $this->validateList($filter->getValue()),
    };
  }

  /**
   * Validate a scalar or a non-empty list value.
   *
   * @param mixed $value The value to validate.
   * @return void
   * @throws QueryProcessingException If the value is neither a scalar nor a non-empty list.
   */
  public function validateScalarOrList(mixed $value): void
  {
    if (is_array($value)) {
      $this->validateList($value);

      return;
    }

    $this->validateScalar($value);
  }

  /**
   * Validate a non-empty list of scalars.
   *
   * @param mixed $value The list to validate.
   * @return void
   * @throws QueryProcessingException If the value is not a non-empty array of scalars.
   */
  public function validateList(mixed $value): void
  {
    if (! is_array($value) || $value === []) {
      throw new QueryProcessingException('A list filter value must be a non-empty array.');
    }

    foreach ($value as $item) {
      $this->validateScalar($item);
    }
  }

  /**
   * Validate a two-entry range.
   *
   * @param mixed $value The range to validate.
   * @return void
   * @throws QueryProcessingException If the value is not an array with exactly two scalar entries.
   */
  public function validateRange(mixed $value): void
  {
    if (! is_array($value) || count($value) !== 2) {
      throw new QueryProcessingException('A range filter value must be an array with exactly two entries.');
    }

    foreach ($value as $item) {
      $this->validateScalar($item);
    }
  }

  /**
   * Validate the sort list.
   *
   * @param mixed $sorts The stored parameter value.
   * @return void
   * @throws QueryProcessingException If the value is not a non-empty array of QuerySort instances.
   */
  public function validateSorts(mixed $sorts): void
  {
    if (! is_array($sorts) || $sorts === []) {
      throw new QueryProcessingException('`sort_by` must be a non-empty array of QuerySort instances.');
    }

    foreach ($sorts as $sort) {
      if (! $sort instanceof QuerySort) {
        throw new QueryProcessingException('`sort_by` entries must be QuerySort instances.');
      }
    }
  }

  /**
   * Validate the include list.
   *
   * @param mixed $includes The stored parameter value.
   * @return void
   * @throws QueryProcessingException If the value is not a non-empty array of QueryInclude instances.
   */
  public function validateIncludes(mixed $includes): void
  {
    if (! is_array($includes) || $includes === []) {
      throw new QueryProcessingException('`include_fields` must be a non-empty array of QueryInclude instances.');
    }

    foreach ($includes as $include) {
      if (! $include instanceof QueryInclude) {
        throw new QueryProcessingException('`include_fields` entries must be QueryInclude instances.');
      }
    }
  }

  /**
   * Validate the pagination value.
   *
   * @param mixed $paginate The stored parameter value.
   * @return void
   * @throws QueryProcessingException If the value is not a QueryPaginate instance.
   */
  public function validatePagination(mixed $paginate): void
  {
    if (! $paginate instanceof QueryPaginate) {
      throw new QueryProcessingException('`paginate` must be a QueryPaginate instance.');
    }
  }

  /**
   * Validate a bulk import batch size.
   *
   * @param int $batchSize The number of documents sent per request.
   * @return void
   * @throws QueryProcessingException If the batch size is less than 1.
   */
  public static function validateBatchSize(int $batchSize): void
  {
    if ($batchSize < 1) {
      throw new QueryProcessingException(sprintf(
        'Batch size must be at least 1, %d given.',
        $batchSize,
      ));
    }
  }

  /**
   * Validate an optional `filter_by` expression.
   *
   * @param string|null $filterBy The filter expression, or null when unset.
   * @return void
   * @throws QueryProcessingException If the expression is a whitespace-only string.
   */
  public static function validateFilterExpression(?string $filterBy): void
  {
    if ($filterBy !== null && trim($filterBy) === '') {
      throw new QueryProcessingException('`filter_by` must be a non-empty string or null.');
    }
  }

  /**
   * Validate a list of field names.
   *
   * @param array $fields The field names to validate.
   * @return void
   * @throws QueryProcessingException If an entry is not a non-empty string.
   */
  public static function validateFieldNames(array $fields): void
  {
    foreach ($fields as $field) {
      if (! is_string($field) || trim($field) === '') {
        throw new QueryProcessingException('Field names must be non-empty strings.');
      }
    }
  }

  /**
   * Validate one scalar value.
   *
   * @param mixed $value The value to validate.
   * @return void
   * @throws QueryProcessingException If the value is not a scalar.
   */
  private function validateScalar(mixed $value): void
  {
    if (! is_scalar($value)) {
      throw new QueryProcessingException(sprintf(
        'Filter values must be scalar, %s given.',
        get_debug_type($value),
      ));
    }
  }
}
