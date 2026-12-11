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

}
