<?php

namespace Yb\Typesense\Validators;

class TypesenseValidator
{

  /**
   * Query validator instance
   *
   * @var ?TypesenseQueryValidator
   */
  private ?TypesenseQueryValidator $query = null;

  /**
   * Schema validator instance
   *
   * @var ?TypesenseSchemaValidator
   */
  private ?TypesenseSchemaValidator $schema = null;

  /**
   * Constructor
   *
   * @param ?TypesenseQueryValidator $query Optional query validator instance
   * @param ?TypesenseSchemaValidator $schema Optional schema validator instance
   * @return void
   */
  public function __construct(
    ?TypesenseQueryValidator $query = null,
    ?TypesenseSchemaValidator $schema = null
  ) {
    $this->query = $query;
    $this->schema = $schema;
  }

  /**
   * Set query validator instance
   *
   * @param TypesenseQueryValidator $query
   * @return self
   */
  public function setQuery(TypesenseQueryValidator $query): self
  {
    $this->query = $query;
    return $this;
  }

  /**
   * Get query validator instance, creating it on first access
   *
   * @return TypesenseQueryValidator
   */
  public function query(): TypesenseQueryValidator
  {
    return $this->query ??= new TypesenseQueryValidator();
  }

  /**
   * Set schema validator instance
   *
   * @param TypesenseSchemaValidator $schema
   * @return self
   */
  public function setSchema(TypesenseSchemaValidator $schema): self
  {
    $this->schema = $schema;
    return $this;
  }

  /**
   * Get schema validator instance, creating it on first access
   *
   * @return TypesenseSchemaValidator
   */
  public function schema(): TypesenseSchemaValidator
  {
    return $this->schema ??= new TypesenseSchemaValidator();
  }

}
