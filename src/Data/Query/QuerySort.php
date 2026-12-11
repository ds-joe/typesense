<?php

declare(strict_types=1);

namespace Yb\Typesense\Data\Query;

use Yb\Typesense\Enums\Query\QuerySortTypeEnum;

class QuerySort
{
  /**
   * Field name
   *
   * @var string
   */
  private string $field;

  /**
   * Sort type
   *
   * @var QuerySortTypeEnum
   */
  private QuerySortTypeEnum $type;

  /**
   * Constructor
   *
   * @param string $field The field to sort on.
   * @param QuerySortTypeEnum $type The sort direction.
   * @return void
   */
  public function __construct(
    string $field,
    QuerySortTypeEnum $type = QuerySortTypeEnum::ASC
  ) {
    $this->setField($field);
    $this->type = $type;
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
   * Get the sort type.
   *
   * @return QuerySortTypeEnum
   */
  public function getType(): QuerySortTypeEnum
  {
    return $this->type;
  }

  /**
   * Set the sort type.
   *
   * @param QuerySortTypeEnum $type
   * @return self
   */
  public function setType(QuerySortTypeEnum $type): self
  {
    $this->type = $type;

    return $this;
  }
}
