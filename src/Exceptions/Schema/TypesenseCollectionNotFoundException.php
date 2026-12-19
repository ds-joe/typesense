<?php

namespace Yb\Typesense\Exceptions\Schema;

use Throwable;
use Typesense\Exceptions\ObjectNotFound;

/**
 * Thrown when a Typesense collection does not exist.
 */
class TypesenseCollectionNotFoundException extends ObjectNotFound
{
  /**
   * Collection name
   *
   * @var string
   */
  private string $collectionName;

  /**
   * Constructor
   *
   * @param string $collectionName
   * @param Throwable|null $previous
   * @return void
   */
  public function __construct(string $collectionName, ?Throwable $previous = null)
  {
    $this->collectionName = $collectionName;

    parent::__construct(
      sprintf('Typesense collection `%s` does not exist.', $collectionName),
      404,
      $previous,
    );
  }

  /**
   * Get the collection name
   *
   * @return string
   */
  public function getCollectionName(): string
  {
    return $this->collectionName;
  }
}
