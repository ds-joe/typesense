<?php

namespace Yb\Typesense\Enums\Query;

/**
 * Merge strategy applied to a joined collection inside `include_fields`.
 *
 * Only meaningful on a column that targets a related collection
 * (`$collection(field, strategy:...)`); root fields carry no strategy.
 */
enum QueryIncludeStrategyEnum: string
{
  /**
   * Flatten the joined fields onto the parent document.
   */
  case MERGE = 'merge';

  /**
   * Nest the joined document under an object keyed by the collection name.
   */
  case NEST = 'nest';

  /**
   * Nest the joined documents under an array keyed by the collection name.
   */
  case NEST_ARRAY = 'nest_array';

  /**
   * Get the fragment this case contributes to an `include_fields` query string.
   *
   * @return string
   */
  public function toQueryString(): string
  {
    return 'strategy:' . $this->value;
  }

}
