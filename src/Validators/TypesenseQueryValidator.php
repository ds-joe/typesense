<?php

namespace Yb\Typesense\Validators;

use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Data\Query\QueryFilter;
use Yb\Typesense\Data\Query\QueryInclude;
use Yb\Typesense\Data\Query\QueryPaginate;
use Yb\Typesense\Data\Query\QueryRelation;
use Yb\Typesense\Data\Query\QuerySearch;
use Yb\Typesense\Data\Query\QuerySort;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;
use Yb\Typesense\Enums\Query\QuerySearchTypeEnum;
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
  public static function validateSearch(mixed $search): void
  {
    if (! $search instanceof QuerySearch) {
      throw new QueryProcessingException('`q` must be a QuerySearch instance.');
    }
  }

  /**
   * Validate the search matching mode(s).
   *
   * @param mixed $type The stored matching mode.
   * @return void
   * @throws QueryProcessingException If the value is not a QuerySearchTypeEnum or a non-empty list of them.
   */
  public static function validateSearchTypes(mixed $type): void
  {
    if ($type instanceof QuerySearchTypeEnum) {
      return;
    }

    if (! is_array($type) || $type === []) {
      throw new QueryProcessingException('Search matching modes must be a QuerySearchTypeEnum or a non-empty list of them.');
    }

    foreach ($type as $mode) {
      if (! $mode instanceof QuerySearchTypeEnum) {
        throw new QueryProcessingException('Search matching mode lists must contain QuerySearchTypeEnum cases.');
      }
    }
  }

  /**
   * Validate the `query_by` field list.
   *
   * @param mixed $fields The stored parameter value.
   * @return void
   * @throws QueryProcessingException If the value is not a non-empty array of non-empty strings.
   */
  public static function validateQueryBy(mixed $fields): void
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
  public static function validateQueryByRequired(string $query, ?string $queryBy): void
  {
    if ($query !== '*' && $queryBy === null) {
      throw new QueryProcessingException('`query_by` is required when a search term is given.');
    }
  }

  /**
   * Validate the filter list.
   *
   * Every entry must be a QueryFilter with a valid field name.
   *
   * @param mixed $filters The stored parameter value.
   * @return void
   * @throws QueryProcessingException If the value is not a non-empty array of valid QueryFilter instances.
   */
  public static function validateFilters(mixed $filters): void
  {
    if (! is_array($filters) || $filters === []) {
      throw new QueryProcessingException('`filter_by` must be a non-empty array of QueryFilter instances.');
    }

    foreach ($filters as $filter) {
      if (! $filter instanceof QueryFilter) {
        throw new QueryProcessingException('`filter_by` entries must be QueryFilter instances.');
      }

      self::validateFilterField($filter->getField());
    }
  }

  /**
   * Validate a filter field name.
   *
   * Field names may contain letters, digits, underscores, dots, dollar signs
   * and hyphens (for example `price`, `author.name` or `$countries.code`), but
   * no filter operators or whitespace.
   *
   * @param mixed $field The candidate field name.
   * @return void
   * @throws QueryProcessingException If the field name is empty or contains invalid characters.
   */
  public static function validateFilterField(mixed $field): void
  {
    if (
      ! is_string($field)
      || $field === ''
      || preg_match('/^[A-Za-z0-9_.$-]+$/', $field) !== 1
    ) {
      throw new QueryProcessingException(sprintf(
        'Filter field must be a non-empty field name, `%s` given.',
        is_string($field) ? $field : get_debug_type($field),
      ));
    }
  }

  /**
   * Validate a list of query instances for a multi-search.
   *
   * @param mixed $queries The stored query list.
   * @return void
   * @throws QueryProcessingException If the value is not a non-empty array of Query instances.
   */
  public static function validateQueries(mixed $queries): void
  {
    if (! is_array($queries) || $queries === []) {
      throw new QueryProcessingException('Multi-search requires a non-empty array of Query instances.');
    }

    foreach ($queries as $query) {
      if (! $query instanceof Query) {
        throw new QueryProcessingException('Multi-search entries must be Query instances.');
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
  public static function validateFilterValue(QueryFilter $filter): void
  {
    match ($filter->getType()) {
      QueryFilterTypeEnum::DEFAULT,
      QueryFilterTypeEnum::EXACT,
      QueryFilterTypeEnum::NOT_EQUAL => self::validateScalarOrList($filter->getValue()),
      QueryFilterTypeEnum::RANGE => self::validateRange($filter->getValue()),
      QueryFilterTypeEnum::IN => self::validateList($filter->getValue()),
      QueryFilterTypeEnum::NOT => self::validateScalar($filter->getValue()),
      QueryFilterTypeEnum::GREATER_THAN,
      QueryFilterTypeEnum::GREATER_THAN_OR_EQUAL,
      QueryFilterTypeEnum::LESS_THAN,
      QueryFilterTypeEnum::LESS_THAN_OR_EQUAL => self::validateComparable($filter->getValue()),
    };
  }

  /**
   * Validate a scalar or a non-empty list value.
   *
   * @param mixed $value The value to validate.
   * @return void
   * @throws QueryProcessingException If the value is neither a scalar nor a non-empty list.
   */
  public static function validateScalarOrList(mixed $value): void
  {
    if (is_array($value)) {
      self::validateList($value);

      return;
    }

    self::validateScalar($value);
  }

  /**
   * Validate a non-empty list of scalars.
   *
   * @param mixed $value The list to validate.
   * @return void
   * @throws QueryProcessingException If the value is not a non-empty array of scalars.
   */
  public static function validateList(mixed $value): void
  {
    if (! is_array($value) || $value === []) {
      throw new QueryProcessingException('A list filter value must be a non-empty array.');
    }

    foreach ($value as $item) {
      self::validateScalar($item);
    }
  }

  /**
   * Validate a two-entry range.
   *
   * @param mixed $value The range to validate.
   * @return void
   * @throws QueryProcessingException If the value is not an array with exactly two scalar entries.
   */
  public static function validateRange(mixed $value): void
  {
    if (! is_array($value) || count($value) !== 2) {
      throw new QueryProcessingException('A range filter value must be an array with exactly two entries.');
    }

    foreach ($value as $item) {
      self::validateScalar($item);
    }
  }

  /**
   * Validate a numeric comparison value.
   *
   * @param mixed $value The value to validate.
   * @return void
   * @throws QueryProcessingException If the value is not an int, float or numeric string.
   */
  public static function validateComparable(mixed $value): void
  {
    if (is_int($value) || is_float($value)) {
      return;
    }

    if (is_string($value) && is_numeric($value)) {
      return;
    }

    throw new QueryProcessingException(sprintf(
      'Comparison filter values must be numeric, %s given.',
      get_debug_type($value),
    ));
  }

  /**
   * Validate the `query_by_weights` list.
   *
   * @param mixed $weights The stored weights.
   * @param array<int, string>|null $queryBy The configured query_by fields, if any.
   * @return void
   * @throws QueryProcessingException If the weights are invalid or do not match query_by.
   */
  public static function validateQueryByWeights(mixed $weights, ?array $queryBy): void
  {
    if (! is_array($weights) || $weights === []) {
      throw new QueryProcessingException('`query_by_weights` must be a non-empty list of integers.');
    }

    foreach ($weights as $weight) {
      # Accept integers and the digit-only strings produced by the string form.
      $valid = is_int($weight) || (is_string($weight) && ctype_digit(trim($weight)));

      if (! $valid || (int) $weight < 0 || (int) $weight > 127) {
        throw new QueryProcessingException('`query_by_weights` values must be integers between 0 and 127.');
      }
    }

    if ($queryBy !== null && count($weights) !== count($queryBy)) {
      throw new QueryProcessingException('`query_by_weights` must have the same number of entries as `query_by`.');
    }
  }

  /**
   * Validate a list of field names.
   *
   * @param mixed $fields The stored field list.
   * @param string $label Parameter name used in error messages.
   * @return void
   * @throws QueryProcessingException If the value is not a non-empty list of non-empty strings.
   */
  public static function validateFieldList(mixed $fields, string $label): void
  {
    if (! is_array($fields) || $fields === []) {
      throw new QueryProcessingException(sprintf('`%s` must be a non-empty list of field names.', $label));
    }

    foreach ($fields as $field) {
      if (! is_string($field) || trim($field) === '') {
        throw new QueryProcessingException(sprintf('`%s` entries must be non-empty strings.', $label));
      }
    }
  }

  /**
   * Validate a non-negative integer.
   *
   * @param mixed $value The value to validate.
   * @param string $label Parameter name used in error messages.
   * @return void
   * @throws QueryProcessingException If the value is not an integer >= 0.
   */
  public static function validateNonNegativeInt(mixed $value, string $label): void
  {
    if (! is_int($value) || $value < 0) {
      throw new QueryProcessingException(sprintf('`%s` must be an integer >= 0.', $label));
    }
  }

  /**
   * Validate a positive integer.
   *
   * @param mixed $value The value to validate.
   * @param string $label Parameter name used in error messages.
   * @return void
   * @throws QueryProcessingException If the value is not an integer >= 1.
   */
  public static function validatePositiveInt(mixed $value, string $label): void
  {
    if (! is_int($value) || $value < 1) {
      throw new QueryProcessingException(sprintf('`%s` must be an integer >= 1.', $label));
    }
  }

  /**
   * Validate a non-empty string.
   *
   * @param mixed $value The value to validate.
   * @param string $label Parameter name used in error messages.
   * @return void
   * @throws QueryProcessingException If the value is not a non-empty string.
   */
  public static function validateNonEmptyString(mixed $value, string $label): void
  {
    if (! is_string($value) || trim($value) === '') {
      throw new QueryProcessingException(sprintf('`%s` must be a non-empty string.', $label));
    }
  }

  /**
   * Validate a boolean.
   *
   * @param mixed $value The value to validate.
   * @param string $label Parameter name used in error messages.
   * @return void
   * @throws QueryProcessingException If the value is not a boolean.
   */
  public static function validateBool(mixed $value, string $label): void
  {
    if (! is_bool($value)) {
      throw new QueryProcessingException(sprintf('`%s` must be a boolean.', $label));
    }
  }

  /**
   * Validate the sort list.
   *
   * @param mixed $sorts The stored parameter value.
   * @return void
   * @throws QueryProcessingException If the value is not a non-empty array of QuerySort instances.
   */
  public static function validateSorts(mixed $sorts): void
  {
    if (! is_array($sorts) || $sorts === []) {
      throw new QueryProcessingException('`sort_by` must be a non-empty array of QuerySort instances.');
    }

    if (count($sorts) > 3) {
      throw new QueryProcessingException('`sort_by` accepts at most 3 sort fields.');
    }

    foreach ($sorts as $sort) {
      if (! $sort instanceof QuerySort) {
        throw new QueryProcessingException('`sort_by` entries must be QuerySort instances.');
      }
    }
  }

  /**
   * Validate a related-collection selector.
   *
   * @param QueryRelation $relation The relation to validate.
   * @return void
   * @throws QueryProcessingException If the collection name or field list is invalid.
   */
  public static function validateRelation(QueryRelation $relation): void
  {
    $collection = $relation->getCollection();

    if ($collection === '' || preg_match('/^[A-Za-z0-9_-]+$/', $collection) !== 1) {
      throw new QueryProcessingException(sprintf(
        'Relation collection must be a non-empty collection name, `%s` given.',
        $collection,
      ));
    }

    $fields = $relation->getFields();

    if ($fields === '*') {
      return;
    }

    $fields = is_array($fields) ? $fields : [$fields];

    if ($fields === []) {
      throw new QueryProcessingException('Relation fields must not be empty; use `*` for every field.');
    }

    foreach ($fields as $field) {
      if (! is_string($field) || trim($field) === '' || preg_match('/[(),]/', $field) === 1) {
        throw new QueryProcessingException('Relation fields must be non-empty field names without `(`, `)` or `,`.');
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
  public static function validateIncludes(mixed $includes): void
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
  public static function validatePagination(mixed $paginate): void
  {
    if (! $paginate instanceof QueryPaginate) {
      throw new QueryProcessingException('`paginate` must be a QueryPaginate instance.');
    }

    if ($paginate->getPerPage() < 1 || $paginate->getPerPage() > 250) {
      throw new QueryProcessingException('Typesense per_page must be between 1 and 250.');
    }

    if ($paginate->getPage() < 1) {
      throw new QueryProcessingException('Typesense page must be greater than or equal to 1.');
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
  private static function validateScalar(mixed $value): void
  {
    if (! is_scalar($value)) {
      throw new QueryProcessingException(sprintf(
        'Filter values must be scalar, %s given.',
        get_debug_type($value),
      ));
    }
  }
}
