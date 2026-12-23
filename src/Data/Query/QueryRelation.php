<?php

namespace Yb\Typesense\Data\Query;

use Yb\Typesense\Enums\Query\QueryIncludeStrategyEnum;

/**
 * One related collection loaded into search hits (`$collection(fields)`).
 *
 * Rendered into an include selector by {@see self::toSelector()} and consumed
 * by {@see Query::with()}.
 */
final class QueryRelation
{
  /**
   * Related collection name
   *
   * @var string
   */
  private string $collection;

  /**
   * Fields to return from the related collection
   *
   * @var array<int, string>|string
   */
  private array|string $fields;

  /**
   * Merge strategy applied to the related document
   *
   * @var ?QueryIncludeStrategyEnum
   */
  private ?QueryIncludeStrategyEnum $strategy;

  /**
   * Constructor
   *
   * @param string $collection Related collection name.
   * @param array<int, string>|string $fields Fields to return, or `*` for every field.
   * @param ?QueryIncludeStrategyEnum $strategy How the related document is merged into the hit.
   * @return void
   */
  public function __construct(
    string $collection,
    array|string $fields = '*',
    ?QueryIncludeStrategyEnum $strategy = null,
  ) {
    $this->setCollection($collection);
    $this->setFields($fields);
    $this->strategy = $strategy;
  }

  /**
   * Get the related collection name.
   *
   * @return string
   */
  public function getCollection(): string
  {
    return $this->collection;
  }

  /**
   * Set the related collection name.
   *
   * @param string $collection
   * @return self
   */
  public function setCollection(string $collection): self
  {
    $this->collection = trim($collection);

    return $this;
  }

  /**
   * Get the fields to return.
   *
   * @return array<int, string>|string
   */
  public function getFields(): array|string
  {
    return $this->fields;
  }

  /**
   * Set the fields to return.
   *
   * @param array<int, string>|string $fields
   * @return self
   */
  public function setFields(array|string $fields): self
  {
    $this->fields = is_array($fields) ? array_values($fields) : trim($fields);

    return $this;
  }

  /**
   * Get the merge strategy.
   *
   * @return ?QueryIncludeStrategyEnum
   */
  public function getStrategy(): ?QueryIncludeStrategyEnum
  {
    return $this->strategy;
  }

  /**
   * Set the merge strategy.
   *
   * @param ?QueryIncludeStrategyEnum $strategy
   * @return self
   */
  public function setStrategy(?QueryIncludeStrategyEnum $strategy): self
  {
    $this->strategy = $strategy;

    return $this;
  }

  /**
   * Render the joined selector, without the strategy.
   *
   * @return string
   */
  public function toSelector(): string
  {
    $fields = is_array($this->fields) ? implode(',', $this->fields) : $this->fields;

    return sprintf('$%s(%s)', $this->collection, $fields);
  }

  /**
   * Render the selector as an include entry carrying the merge strategy.
   *
   * @return QueryInclude
   */
  public function toInclude(): QueryInclude
  {
    return new QueryInclude($this->toSelector(), $this->strategy);
  }
}
