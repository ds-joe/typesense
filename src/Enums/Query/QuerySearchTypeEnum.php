<?php

namespace Yb\Typesense\Enums\Query;

use App\Service\TypesenseManager\Data\Query\Query;

/**
 * Matching mode applied to the main search term (`q`).
 */
enum QuerySearchTypeEnum: string
{
  /**
   * Typeahead matching — the last token of `q` is treated as a prefix.
   */
  case DEFAULT = 'default';

  /**
   * Whole token matching — `q` must match complete words.
   */
  case EXACT = 'exact';

}
