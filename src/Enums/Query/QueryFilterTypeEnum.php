<?php

namespace Yb\Typesense\Enums\Query;

/**
 * Shape of a single `filter_by` fragment.
 */
enum QueryFilterTypeEnum: string
{
  /**
   * Default filter using `column:term*`
   */
  case DEFAULT = 'default';

  /**
   * Exact filter using `column:=term`
   */
  case EXACT = 'exact';

  /**
   * Range filter using `column:[first..second]`
   */
  case RANGE = 'range';

  /**
   * In filter using `column:[first,second,...]`
   */
  case IN = 'in';

  /**
   * Not-equal filter using `column:!=term` (a list renders as `column:!=[a,b]`)
   */
  case NOT_EQUAL = 'not_equal';

  /**
   * Negated word filter using `column:!term`
   */
  case NOT = 'not';

  /**
   * Greater-than comparison using `column:>value`
   */
  case GREATER_THAN = 'greater_than';

  /**
   * Greater-than-or-equal comparison using `column:>=value`
   */
  case GREATER_THAN_OR_EQUAL = 'greater_than_or_equal';

  /**
   * Less-than comparison using `column:<value`
   */
  case LESS_THAN = 'less_than';

  /**
   * Less-than-or-equal comparison using `column:<=value`
   */
  case LESS_THAN_OR_EQUAL = 'less_than_or_equal';

  /**
   * Get the operator this case contributes to a `filter_by` expression.
   *
   * `DEFAULT`, `RANGE` and `IN` share the plain `:` separator; their value
   * shape (scalar, range bounds, list) differentiates them.
   *
   * @return string
   */
  public function operator(): string
  {
    return match ($this) {
      self::DEFAULT, self::RANGE, self::IN => ':',
      self::EXACT => ':=',
      self::NOT_EQUAL => ':!=',
      self::NOT => ':!',
      self::GREATER_THAN => ':>',
      self::GREATER_THAN_OR_EQUAL => ':>=',
      self::LESS_THAN => ':<',
      self::LESS_THAN_OR_EQUAL => ':<=',
    };
  }

  /**
   * Whether the case is a numeric comparison operator.
   *
   * @return bool
   */
  public function isComparison(): bool
  {
    return match ($this) {
      self::GREATER_THAN,
      self::GREATER_THAN_OR_EQUAL,
      self::LESS_THAN,
      self::LESS_THAN_OR_EQUAL => true,
      default => false,
    };
  }
}
