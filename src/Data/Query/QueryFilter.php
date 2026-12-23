<?php

namespace Yb\Typesense\Data\Query;

use Yb\Typesense\Enums\Query\QueryFilterConditionEnum;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;

class QueryFilter
{
  /**
   * Field name
   *
   * @var string
   */
  private string $field;

  /**
   * Filter value
   *
   * @var string|int|float|bool|array<int|float|string>
   */
  private string|int|float|bool|array $value;

  /**
   * Filter type
   *
   * @var QueryFilterTypeEnum
   */
  private QueryFilterTypeEnum $type;

  /**
   * Filter condition
   *
   * @var QueryFilterConditionEnum
   */
  private QueryFilterConditionEnum $condition;

  /**
   * Constructor
   *
   * @param string $field
   * @param string|int|float|bool|array<int|float|string> $value
   * @param QueryFilterTypeEnum $type
   * @param QueryFilterConditionEnum $condition
   * @return void
   */
  public function __construct(
    string $field,
    string|int|float|bool|array $value,
    QueryFilterTypeEnum $type = QueryFilterTypeEnum::DEFAULT,
    QueryFilterConditionEnum $condition = QueryFilterConditionEnum::AND,
  ) {
    $this->setField($field);
    $this->value = $value;
    $this->type = $type;
    $this->condition = $condition;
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
   * The name is trimmed before it is stored; it is validated by
   * {@see \Yb\Typesense\Validators\TypesenseQueryValidator} when the filter is
   * added to a query.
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
   * Get the filter value.
   *
   * @return string|int|float|bool|array<int|float|string>
   */
  public function getValue(): string|int|float|bool|array
  {
    return $this->value;
  }

  /**
   * Set the filter value.
   *
   * @param string|int|float|bool|array<int|float|string> $value
   * @return self
   */
  public function setValue(string|int|float|bool|array $value): self
  {
    $this->value = $value;
    return $this;
  }

  /**
   * Get the filter type.
   *
   * @return QueryFilterTypeEnum
   */
  public function getType(): QueryFilterTypeEnum
  {
    return $this->type;
  }

  /**
   * Set the filter type.
   *
   * @param QueryFilterTypeEnum $type
   * @return self
   */
  public function setType(QueryFilterTypeEnum $type): self
  {
    $this->type = $type;
    return $this;
  }

  /**
   * Get the filter condition.
   *
   * @return QueryFilterConditionEnum
   */
  public function getCondition(): QueryFilterConditionEnum
  {
    return $this->condition;
  }

  /**
   * Set the filter condition.
   *
   * @param QueryFilterConditionEnum $condition
   * @return self
   */
  public function setCondition(QueryFilterConditionEnum $condition): self
  {
    $this->condition = $condition;
    return $this;
  }


}
