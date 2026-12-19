<?php

namespace Yb\Typesense\Transformers;

class TypesenseTransformer
{

  /**
   * Query transformer instance
   *
   * @var ?TypesenseQueryTransformer
   */
  private ?TypesenseQueryTransformer $query = null;

  /**
   * Constructor
   *
   * @param ?TypesenseQueryTransformer $query Optional query transformer instance
   * @return void
   */
  public function __construct(
    ?TypesenseQueryTransformer $query = null
  ) {
    $this->query = $query;
  }

  /**
   * Set query transformer instance
   *
   * @param TypesenseQueryTransformer $query
   * @return self
   */
  public function setQuery(TypesenseQueryTransformer $query): self
  {
    $this->query = $query;
    return $this;
  }

  /**
   * Get query transformer instance, creating it on first access
   *
   * @return TypesenseQueryTransformer
   */
  public function query(): TypesenseQueryTransformer
  {
    return $this->query ??= new TypesenseQueryTransformer();
  }

}
