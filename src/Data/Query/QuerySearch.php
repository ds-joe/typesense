<?php

namespace Yb\Typesense\Data\Query;

use Yb\Typesense\Enums\Query\QuerySearchTypeEnum;

/**
 * Value object representing the main search term (`q`) and token matching mode
 * (`prefix`) for a Typesense search query.
 *
 * Maps `QuerySearchTypeEnum` modes to Typesense prefix behavior:
 * - `QuerySearchTypeEnum::DEFAULT`: Typeahead matching (`prefix => true`), treating the last token as a prefix.
 * - `QuerySearchTypeEnum::EXACT`: Whole-token matching (`prefix => false`), requiring complete word matches.
 */
class QuerySearch
{
  /**
   * Trimmed search query string (`q`).
   *
   * @var string
   */
  private string $term;

  /**
   * Token matching mode controlling whether the last token is evaluated as a prefix (`DEFAULT`)
   * or matched strictly as a whole word (`EXACT`).
   *
   * @var QuerySearchTypeEnum
   */
  private QuerySearchTypeEnum $type;

  /**
   * Initialize a new search query value object.
   *
   * @param string              $term The search text to query (defaults to `*` for match-all browse queries).
   * @param QuerySearchTypeEnum $type Token matching mode: `DEFAULT` for typeahead prefix matching,
   *                                  or `EXACT` for whole-token matching.
   */
  public function __construct(
    string $term = '*',
    QuerySearchTypeEnum $type = QuerySearchTypeEnum::DEFAULT
  ) {
    $this->setTerm($term);
    $this->setType($type);
  }

  /**
   * Set the search query string (`q`), trimming leading and trailing whitespace.
   *
   * @param string $term The search text to query.
   * @return self
   */
  public function setTerm(string $term): self
  {
    $this->term = trim($term);
    return $this;
  }

  /**
   * Retrieve the normalized search query string (`q`).
   *
   * @return string
   */
  public function getTerm(): string
  {
    return $this->term;
  }

  /**
   * Set the token matching mode (`DEFAULT` for prefix/typeahead, `EXACT` for whole-word matching).
   *
   * @param QuerySearchTypeEnum $type The token matching mode.
   * @return self
   */
  public function setType(QuerySearchTypeEnum $type): self
  {
    $this->type = $type;
    return $this;
  }

  /**
   * Retrieve the configured token matching mode (`DEFAULT` or `EXACT`).
   *
   * @return QuerySearchTypeEnum
   */
  public function getType(): QuerySearchTypeEnum
  {
    return $this->type;
  }

  /**
   * Determine whether the search acts as a match-all browse query (`*`).
   *
   * @return bool
   */
  public function isWildcard(): bool
  {
    return $this->term === '' || $this->term === '*';
  }
}
