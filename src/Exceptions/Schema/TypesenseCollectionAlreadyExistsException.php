<?php

namespace Yb\Typesense\Exceptions\Schema;

use Throwable;
use Typesense\Exceptions\ObjectAlreadyExists;

/**
 * Thrown when a Typesense collection with the same name already exists.
 */
class TypesenseCollectionAlreadyExistsException extends ObjectAlreadyExists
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
      sprintf('Typesense collection `%s` already exists.', $collectionName),
      409,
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
