<?php

namespace Yb\Typesense\Enums\Query;

/**
 * Logical operator used to join two `filter_by` fragments.
 */
enum QueryFilterConditionEnum: string
{
  /**
   * Both fragments must match — joined with `&&`.
   */
  case AND = 'and';

  /**
   * Either fragment may match — joined with `||`.
   */
  case OR = 'or';

  /**
   * Get the operator this case contributes to a `filter_by` query string.
   *
   * @return string
   */
  public function toQueryString(): string
  {
    return match ($this) {
      self::AND => '&&',
      self::OR => '||',
    };
  }

}
