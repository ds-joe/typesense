<?php

namespace Yb\Typesense\Data\Schema;

/**
 * A Typesense collection schema, declared by a model through
 * {@see \App\Service\TypesenseManager\Contracts\TypesenseCollectionContract}.
 *
 * The collection knows how to render itself: {@see self::toArray()} returns the
 * create-collection body, resolving its fields through their own `toArray()`.
 */
class Collection
{
  /**
   * Collection name.
   *
   * The name the collection is created under and the one every search addresses,
   * so it is kept equal to the model's table name.
   *
   * @var string
   */
  private string $name;

  /**
   * Fields the collection declares.
   *
   * A document may only carry declared fields, and Typesense rejects a document
   * that omits one that is not optional.
   *
   * @var array<Field>
   */
  private array $fields;

  /**
   * Field used to order results when a search names no `sort_by`.
   *
   * Typesense requires this to be a numeric, non-optional field — which is why
   * timestamps are indexed as `int64` rather than as formatted dates.
   *
   * @var string
   */
  private string $default_sorting_field;

  /**
   * Whether object fields are indexed.
   *
   * Must be enabled before an `object` or `object[]` field can be declared.
   * `null` omits the flag and leaves the engine's own default in place.
   *
   * @var ?bool
   */
  private ?bool $enable_nested_fields;

  /**
   * Constructor
   *
   * @param string $name Collection name.
   * @param array<Field> $fields Fields the collection declares.
   * @param string $default_sorting_field Numeric, non-optional field used as the default order.
   * @param ?bool $enable_nested_fields Whether object fields are indexed; null leaves it to Typesense.
   * @return void
   */
  public function __construct(
    string $name,
    array $fields = [],
    string $default_sorting_field = 'created_at',
    ?bool $enable_nested_fields = null,
  ) {
    $this->setName($name);
    $this->fields = $fields;
    $this->default_sorting_field = $default_sorting_field;
    $this->enable_nested_fields = $enable_nested_fields;
  }

  /**
   * Get the collection name.
   *
   * @return string
   */
  public function getName(): string
  {
    return $this->name;
  }

  /**
   * Set the collection name.
   *
   * @param string $name
   * @return self
   */
  public function setName(string $name): self
  {
    $this->name = trim($name);
    return $this;
  }

  /**
   * Get the declared fields.
   *
   * @return array<Field>
   */
  public function getFields(): array
  {
    return $this->fields;
  }

  /**
   * Set the declared fields.
   *
   * @param array<Field> $fields
   * @return self
   */
  public function setFields(array $fields): self
  {
    $this->fields = $fields;
    return $this;
  }

  /**
   * Get the default sorting field.
   *
   * @return string
   */
  public function getDefaultSortingField(): string
  {
    return $this->default_sorting_field;
  }

  /**
   * Set the default sorting field.
   *
   * @param string $default_sorting_field
   * @return self
   */
  public function setDefaultSortingField(string $default_sorting_field): self
  {
    $this->default_sorting_field = $default_sorting_field;
    return $this;
  }

  /**
   * Get the nested fields flag.
   *
   * @return ?bool
   */
  public function getEnableNestedFields(): ?bool
  {
    return $this->enable_nested_fields;
  }

  /**
   * Set the nested fields flag.
   *
   * @param ?bool $enable_nested_fields
   * @return self
   */
  public function setEnableNestedFields(?bool $enable_nested_fields): self
  {
    $this->enable_nested_fields = $enable_nested_fields;
    return $this;
  }

  /**
   * Render the collection as a Typesense create-collection payload.
   *
   * Nested fields are resolved through their own {@see Field::toArray()}, so no
   * transformer is needed to reach the API shape.
   *
   * @return array<string, mixed>
   */
  public function toArray(): array
  {
    $payload = [
      'name' => $this->name,
      'fields' => array_map(
        fn(Field $field): array => $field->toArray(),
        array_values($this->fields)
      ),
      'default_sorting_field' => $this->default_sorting_field,
    ];

    if ($this->enable_nested_fields !== null) {
      $payload['enable_nested_fields'] = $this->enable_nested_fields;
    }

    return $payload;
  }
}
