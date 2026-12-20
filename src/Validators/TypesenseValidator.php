<?php

declare(strict_types=1);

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
   * Constructor
   *
   * @param ?TypesenseQueryValidator $query Optional query validator instance
   * @return void
   */
  public function __construct(
    ?TypesenseQueryValidator $query = null
  ) {
    $this->query = $query;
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

}
