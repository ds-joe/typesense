<?php

namespace Yb\Typesense\Enums\Query;

/**
 * Direction applied to a `sort_by` column.
 */
enum QuerySortTypeEnum: string
{
  /**
   * Ascending order — `column:asc`.
   */
  case ASC = 'asc';

  /**
   * Descending order — `column:desc`.
   */
  case DESC = 'desc';

  /**
   * Get the direction this case contributes to a `sort_by` query string.
   *
   * @return string
   */
  public function toQueryString(): string
  {
    return $this->value;
  }

}
