<?php

namespace Yb\Typesense\Data\Query;

use Yb\Typesense\Enums\Query\QueryIncludeStrategyEnum;

/**
 * One field returned by a search, optionally reached through a joined collection.
 *
 * A value holder only — the `include_fields` formatting rules live in
 * {@see \Yb\Typesense\Transformers\TypesenseQueryTransformer}.
 */
class QueryInclude
{
  /**
   * Field name
   *
   * @var string
   */
  private string $field;

  /**
   * Merge strategy applied to the joined collection
   *
   * @var ?QueryIncludeStrategyEnum
   */
  private ?QueryIncludeStrategyEnum $strategy;

  /**
   * Constructor
   *
   * @param string $field The field to return, or `*` for every root field.
   * @param ?QueryIncludeStrategyEnum $strategy How the joined document is merged into the result.
   * @return void
   */
  public function __construct(
    string $field,
    ?QueryIncludeStrategyEnum $strategy = null
  ) {
    $this->setField($field);
    $this->strategy = $strategy;
  }

  /**
   * Get the field name.
   *
   * @return string
   */
  public function getField(): string
  {
    return $this->field;
  }

  /**
   * Set the field name.
   *
   * @param string $field
   * @return self
   */
  public function setField(string $field): self
  {
    $this->field = trim($field);

    return $this;
  }

  /**
   * Get the merge strategy.
   *
   * @return QueryIncludeStrategyEnum|null
   */
  public function getStrategy(): ?QueryIncludeStrategyEnum
  {
    return $this->strategy;
  }

  /**
   * Set the merge strategy.
   *
   * @param QueryIncludeStrategyEnum|null $strategy
   * @return self
   */
  public function setStrategy(?QueryIncludeStrategyEnum $strategy): self
  {
    $this->strategy = $strategy;
    return $this;
  }
}
