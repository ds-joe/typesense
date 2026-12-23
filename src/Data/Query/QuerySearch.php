<?php

namespace Yb\Typesense\Data\Query;

use Yb\Typesense\Enums\Query\QuerySearchTypeEnum;

/**
 * Value object representing the main search term (`q`) and token matching
 * mode for a Typesense search query.
 *
 * {@see \Yb\Typesense\Transformers\TypesenseQueryTransformer} maps the stored
 * `QuerySearchTypeEnum` mode(s) to Typesense's `prefix` parameter:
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
   * Matching mode controlling whether the last token is evaluated as a prefix.
   *
   * A single case applies to every queried field; a list applies one case per
   * field, in `query_by` order.
   *
   * @var QuerySearchTypeEnum|array<int, QuerySearchTypeEnum>
   */
  private QuerySearchTypeEnum|array $type;

  /**
   * Initialize a new search query value object.
   *
   * @param string $term The search text to query (defaults to `*` for match-all browse queries).
   * @param QuerySearchTypeEnum|array<int, QuerySearchTypeEnum> $type Token matching mode:
   *        `DEFAULT` for typeahead prefix matching, `EXACT` for whole-token matching,
   *        or a list of cases for per-field control.
   */
  public function __construct(
    string $term = '*',
    QuerySearchTypeEnum|array $type = QuerySearchTypeEnum::DEFAULT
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
   * Set the matching mode.
   *
   * @param QuerySearchTypeEnum|array<int, QuerySearchTypeEnum> $type The token matching mode.
   * @return self
   */
  public function setType(QuerySearchTypeEnum|array $type): self
  {
    $this->type = is_array($type) ? array_values($type) : $type;

    return $this;
  }

  /**
   * Retrieve the configured matching mode.
   *
   * @return QuerySearchTypeEnum|array<int, QuerySearchTypeEnum>
   */
  public function getType(): QuerySearchTypeEnum|array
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
